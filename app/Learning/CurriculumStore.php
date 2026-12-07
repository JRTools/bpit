<?php

namespace App\Learning;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Shared authorization and persistence for the browser and MCP workflows. */
class CurriculumStore
{
    /** @return list<array<string, mixed>> */
    public function list(User $user): array
    {
        return DB::table('curricula')
            ->where(fn ($query) => $query->where('user_id', $user->id)->orWhere('shared', true))
            ->orderBy('title')->orderBy('id')
            ->get()
            ->map(fn (object $plan) => $this->summary($user, $plan))
            ->all();
    }

    /** @return array<string, mixed> */
    public function read(User $user, int $id): array
    {
        $plan = $this->plan($user, $id);
        $editable = $this->canEdit($user, $plan);
        $items = DB::table('curriculum_items')->where('curriculum_id', $id)->orderBy('position')->orderBy('id')->get();
        $objectives = DB::table('curriculum_objectives')->where('curriculum_id', $id)->orderBy('id')->get();
        $itemLinks = DB::table('curriculum_item_objective')->whereIn('item_id', $items->pluck('id'))
            ->orderBy('objective_id')->get()->groupBy('item_id');

        $exerciseLinks = DB::table('curriculum_objective_exercise')
            ->join('learning_exercises', 'learning_exercises.id', '=', 'curriculum_objective_exercise.exercise_id')
            ->whereIn('objective_id', $objectives->pluck('id'))
            ->when(! ($editable && $user->is_admin), fn ($query) => $query->where('learning_exercises.published', true))
            ->orderBy('learning_exercises.position')->orderBy('learning_exercises.id')
            ->get(['objective_id', 'learning_exercises.id', 'track', 'published', 'content'])
            ->groupBy('objective_id');

        $objectivesById = $objectives->mapWithKeys(function (object $objective) use ($exerciseLinks): array {
            $exercises = $exerciseLinks->get($objective->id, collect())->map($this->exerciseSummary(...))->all();

            return [$objective->id => [
                'id' => $objective->id,
                'objective' => $objective->objective,
                'exercises' => $exercises,
                'has_published_content' => collect($exercises)->contains('published', true),
            ]];
        });

        return [
            ...$this->summary($user, $plan),
            'items' => $items->map(fn (object $item) => [
                ...((array) $item),
                'objective_ids' => $itemLinks->get($item->id, collect())->pluck('objective_id')->all(),
            ])->all(),
            'objectives' => $objectivesById->values()->all(),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function availableExercises(User $user, int $id): array
    {
        $this->plan($user, $id, write: true);

        return DB::table('learning_exercises')
            ->when(! $user->is_admin, fn ($query) => $query->where('published', true))
            ->orderBy('position')->orderBy('id')
            ->get(['id', 'track', 'published', 'content'])
            ->map($this->exerciseSummary(...))->all();
    }

    /** @param array<string, mixed> $input */
    public function savePlan(User $user, array $input): int
    {
        $data = Validator::validate($input, [
            'id' => ['sometimes', 'required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'shared' => ['sometimes', 'boolean'],
        ]);
        $values = ['title' => $data['title'], 'updated_at' => now()];

        if (array_key_exists('description', $data)) {
            $values['description'] = $data['description'];
        }

        if (isset($data['shared'])) {
            abort_if($data['shared'] && ! $user->is_admin, 403);
            $values['shared'] = (bool) $data['shared'];
        }

        if (isset($data['id'])) {
            $plan = $this->plan($user, (int) $data['id'], write: true);
            abort_if(isset($values['shared']) && ! $values['shared'] && $plan->shared && (int) $plan->user_id !== $user->id, 403);
            DB::table('curricula')->where('id', $data['id'])->update($values);

            return (int) $data['id'];
        }

        return DB::table('curricula')->insertGetId([...$values, 'user_id' => $user->id, 'created_at' => now()]);
    }

    /** @param array<string, mixed> $input */
    public function saveItem(User $user, int $id, array $input): int
    {
        $this->plan($user, $id, write: true);
        $data = Validator::validate($input, [
            'id' => ['sometimes', 'required', 'integer', 'min:1', 'prohibits:parent_id'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:255'],
            'reference' => ['sometimes', 'nullable', 'string', 'max:255'],
            'position' => ['sometimes', 'integer', 'between:0,65535'],
        ]);
        $values = ['title' => $data['title'], 'reference' => $data['reference'] ?? null, 'position' => $data['position'] ?? 0];

        if (isset($data['id'])) {
            $this->item($id, (int) $data['id']);
            DB::table('curriculum_items')->where('id', $data['id'])->update($values);

            return (int) $data['id'];
        }
        if (isset($data['parent_id'])) {
            $this->item($id, (int) $data['parent_id']);
        }

        return DB::table('curriculum_items')->insertGetId([
            ...$values, 'curriculum_id' => $id, 'parent_id' => $data['parent_id'] ?? null,
        ]);
    }

    /** @param array<string, mixed> $input */
    public function saveObjective(User $user, int $id, array $input): int
    {
        $this->plan($user, $id, write: true);
        $data = Validator::validate($input, [
            'id' => ['sometimes', 'required', 'integer', 'min:1'],
            'item_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'objective' => ['required', 'string', 'max:4000'],
        ]);

        return DB::transaction(function () use ($id, $data): int {
            if (isset($data['id'])) {
                $objective = (int) $data['id'];
                $this->objective($id, $objective);
                DB::table('curriculum_objectives')->where('id', $objective)->update(['objective' => $data['objective']]);
            } else {
                $objective = DB::table('curriculum_objectives')->insertGetId([
                    'curriculum_id' => $id, 'objective' => $data['objective'],
                ]);
            }
            if (isset($data['item_id'])) {
                $item = (int) $data['item_id'];
                $this->item($id, $item);
                $this->link('curriculum_item_objective', ['item_id' => $item, 'objective_id' => $objective], true);
            }

            return $objective;
        });
    }

    /** @param array<string, mixed> $input */
    public function setLink(User $user, int $id, array $input): void
    {
        $this->plan($user, $id, write: true);
        $data = Validator::validate($input, [
            'objective_id' => ['required', 'integer', 'min:1'],
            'target' => ['required', Rule::in(['item', 'exercise'])],
            'item_id' => ['required_if:target,item', 'prohibited_unless:target,item', 'integer', 'min:1'],
            'exercise_id' => ['required_if:target,exercise', 'prohibited_unless:target,exercise', 'string', 'max:80'],
            'linked' => ['required', 'boolean'],
        ]);
        $objective = (int) $data['objective_id'];
        $this->objective($id, $objective);
        if ($data['target'] === 'item') {
            $item = (int) $data['item_id'];
            $this->item($id, $item);
            $this->link('curriculum_item_objective', ['item_id' => $item, 'objective_id' => $objective], (bool) $data['linked']);

            return;
        }

        $exercise = DB::table('learning_exercises')->where('id', $data['exercise_id'])->first(['id', 'published']);
        abort_unless($exercise && (! $data['linked'] || $exercise->published || $user->is_admin), 404);
        $this->link('curriculum_objective_exercise', [
            'objective_id' => $objective, 'exercise_id' => $exercise->id,
        ], (bool) $data['linked']);
    }

    /** @return array<string, mixed> */
    public function publishedExercise(User $user, int $plan, string $exercise): array
    {
        $this->plan($user, $plan);
        $content = DB::table('learning_exercises')->where('id', $exercise)->where('published', true)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('curriculum_objective_exercise')
                ->join('curriculum_objectives', 'curriculum_objectives.id', '=', 'curriculum_objective_exercise.objective_id')
                ->whereColumn('exercise_id', 'learning_exercises.id')->where('curriculum_id', $plan))
            ->first(['id', 'track', 'content']);
        abort_unless($content, 404);

        return ['id' => $content->id, 'track' => $content->track, ...json_decode($content->content, true, flags: JSON_THROW_ON_ERROR)];
    }

    private function plan(User $user, int $id, bool $write = false): object
    {
        $plan = DB::table('curricula')->where('id', $id)->first();
        abort_unless($plan && ($plan->shared || $plan->user_id == $user->id), 404);
        abort_if($write && ! $this->canEdit($user, $plan), 403);

        return $plan;
    }

    private function canEdit(User $user, object $plan): bool
    {
        return $plan->shared ? $user->is_admin === true : (int) $plan->user_id === $user->id;
    }

    /** @return array<string, mixed> */
    private function summary(User $user, object $plan): array
    {
        return [
            'id' => $plan->id, 'title' => $plan->title, 'description' => $plan->description,
            'shared' => (bool) $plan->shared, 'editable' => $this->canEdit($user, $plan),
            'visibility_editable' => $user->is_admin === true && (int) $plan->user_id === $user->id,
        ];
    }

    /** @return array<string, mixed> */
    private function exerciseSummary(object $exercise): array
    {
        $content = json_decode($exercise->content, true, flags: JSON_THROW_ON_ERROR);

        return ['id' => $exercise->id, 'track' => $exercise->track, 'title' => $content['title'], 'published' => (bool) $exercise->published];
    }

    private function item(int $plan, int $item): void
    {
        abort_unless(DB::table('curriculum_items')->where('curriculum_id', $plan)->where('id', $item)->exists(), 404);
    }

    private function objective(int $plan, int $objective): void
    {
        abort_unless(DB::table('curriculum_objectives')->where('curriculum_id', $plan)->where('id', $objective)->exists(), 404);
    }

    /** @param array<string, int|string> $keys */
    private function link(string $table, array $keys, bool $linked): void
    {
        if ($linked) {
            DB::table($table)->upsert([$keys], array_keys($keys), [array_key_first($keys)]);
        } else {
            DB::table($table)->where($keys)->delete();
        }
    }
}
