<?php

namespace App\Learning;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Shared authorization and persistence for the browser and MCP workflows. */
class CurriculumStore
{
    public const LEARNING_ROLES = ['explain', 'practice', 'assess'];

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
            ->orderByRaw("case learning_role when 'explain' then 0 when 'practice' then 1 else 2 end")
            ->orderBy('learning_position')->orderBy('learning_exercises.position')->orderBy('learning_exercises.id')
            ->get(['objective_id', 'learning_exercises.id', 'track', 'published', 'content', 'learning_role', 'learning_position'])
            ->groupBy('objective_id');

        $objectivesById = $objectives->mapWithKeys(function (object $objective) use ($exerciseLinks): array {
            $exercises = $exerciseLinks->get($objective->id, collect())->map($this->exerciseSummary(...))->all();

            return [$objective->id => [
                'id' => $objective->id,
                'objective' => $objective->objective,
                'parent_objective_id' => $objective->parent_objective_id,
                'source' => $objective->source,
                'source_reference' => $objective->source_reference,
                'competency_level' => $objective->competency_level,
                'exercises' => $exercises,
                'has_published_content' => collect($exercises)->contains('published', true),
            ]];
        });

        $detailIds = $objectives->whereNotNull('parent_objective_id')->groupBy('parent_objective_id');
        $objectivesById = $objectivesById->map(function (array $goal) use ($detailIds, $objectivesById): array {
            $details = $detailIds->get($goal['id'], collect())->map(
                fn (object $detail) => $objectivesById->get($detail->id),
            );

            return [
                ...$goal,
                'detail_count' => $details->count(),
                'linked_detail_count' => $details->filter(fn (array $detail) => $detail['exercises'] !== [])->count(),
                'published_detail_count' => $details->where('has_published_content', true)->count(),
            ];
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
            'parent_objective_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'source' => ['sometimes', 'nullable', 'string', 'max:100'],
            'source_reference' => ['sometimes', 'nullable', 'string', 'max:160'],
            'competency_level' => ['sometimes', 'nullable', 'string', 'max:160'],
        ]);

        return DB::transaction(function () use ($user, $id, $data): int {
            DB::table('curricula')->where('id', $id)->lockForUpdate()->first();
            $this->plan($user, $id, write: true);
            $goals = DB::table('curriculum_objectives')->where('curriculum_id', $id);
            $existing = null;

            if (isset($data['id'])) {
                $existing = (clone $goals)->where('id', $data['id'])->first();
                abort_unless($existing, 404);
            } elseif (isset($data['source'], $data['source_reference'])) {
                $existing = (clone $goals)->where('source', $data['source'])
                    ->where('source_reference', $data['source_reference'])->first();
            }

            $values = ['objective' => $data['objective']];
            foreach (['parent_objective_id', 'source', 'source_reference', 'competency_level'] as $field) {
                if (array_key_exists($field, $data)) {
                    $values[$field] = $data[$field];
                }
            }
            $effective = [...(array) $existing, ...$values];
            $parentId = $effective['parent_objective_id'] ?? null;
            if ($parentId !== null) {
                $parent = (clone $goals)->where('id', $parentId)->first();
                if (! $parent || $parent->parent_objective_id !== null || (int) $parentId === (int) ($existing->id ?? 0)
                    || ($existing && (clone $goals)->where('parent_objective_id', $existing->id)->exists())) {
                    throw ValidationException::withMessages([
                        'parent_objective_id' => 'Wähle ein anderes übergeordnetes Lernziel aus diesem Lehrplan.',
                    ]);
                }
            }

            $source = $effective['source'] ?? null;
            $reference = $effective['source_reference'] ?? null;
            if (($source === null) !== ($reference === null)) {
                throw ValidationException::withMessages(['source_reference' => 'Quelle und Fundstelle gehören zusammen.']);
            }
            if ($source !== null && (clone $goals)->where('source', $source)->where('source_reference', $reference)
                ->when($existing, fn ($query) => $query->where('id', '!=', $existing->id))->exists()) {
                throw ValidationException::withMessages(['source_reference' => 'Diese Fundstelle ist im Lehrplan bereits vorhanden.']);
            }

            if ($existing) {
                $objective = (int) $existing->id;
                (clone $goals)->where('id', $objective)->update($values);
            } else {
                $objective = DB::table('curriculum_objectives')->insertGetId([...$values, 'curriculum_id' => $id]);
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
            'learning_role' => ['sometimes', 'required', Rule::in(self::LEARNING_ROLES)],
            'learning_position' => ['sometimes', 'integer', 'between:0,65535'],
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
        $keys = ['objective_id' => $objective, 'exercise_id' => $exercise->id];
        $placement = array_intersect_key($data, array_flip(['learning_role', 'learning_position']));
        if ($data['linked'] && $placement !== []) {
            DB::table('curriculum_objective_exercise')->upsert(
                [[...$keys, ...$placement]], array_keys($keys), array_keys($placement),
            );
        } else {
            $this->link('curriculum_objective_exercise', $keys, (bool) $data['linked']);
        }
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

        return ['id' => $exercise->id, 'track' => $exercise->track, 'title' => $content['title'], 'published' => (bool) $exercise->published,
            'learning_role' => $exercise->learning_role ?? 'practice',
            'learning_position' => $exercise->learning_position ?? 0,
        ];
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
