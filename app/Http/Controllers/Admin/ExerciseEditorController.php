<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Learning\CurriculumStore;
use App\Learning\ExamStructure;
use App\Learning\ExerciseInput;
use App\Models\LearningExercise;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ExerciseEditorController extends Controller
{
    public function __construct(private CurriculumStore $curricula) {}

    public function create(Request $request): Response
    {
        return $this->render($request, new LearningExercise);
    }

    public function edit(Request $request, LearningExercise $exercise): Response
    {
        return $this->render($request, $exercise);
    }

    public function search(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:160']]);
        $query = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $data['q']).'%';

        return response()->json($this->objectives($request)
            ->where(fn ($builder) => $builder->whereLike('o.objective', $query)->orWhereLike('o.source_reference', $query))
            ->orderBy('o.id')->limit(30)
            ->get(['o.id', 'o.objective', 'o.source_reference', 'c.title as curriculum']));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new LearningExercise);
    }

    public function update(Request $request, LearningExercise $exercise): RedirectResponse
    {
        return $this->save($request, $exercise);
    }

    private function render(Request $request, LearningExercise $exercise): Response
    {
        $links = $this->objectives($request)
            ->join('curriculum_objective_exercise as link', 'link.objective_id', '=', 'o.id')
            ->where('link.exercise_id', $exercise->id)
            ->orderBy('o.id')->get([
                'o.id', 'o.objective', 'o.source_reference', 'c.title as curriculum', 'link.learning_role', 'link.learning_position',
            ]);

        return Inertia::render('admin/ExerciseEditor', [
            'exercise' => $exercise->exists ? $exercise->only(['id', 'track', 'exam_section', 'position', 'published', 'content']) : null,
            'revision' => $exercise->exists ? $this->revision($exercise) : null,
            'tracks' => config('learning.tracks'),
            'areas' => ExamStructure::areas(),
            'links' => $links,
        ]);
    }

    private function save(Request $request, LearningExercise $exercise): RedirectResponse
    {
        $form = $request->validate([
            'revision' => ['nullable', 'string', 'size:64'],
            'links' => ['present', 'array', 'list', 'max:100'],
            'links.*' => ['required', 'array:id,learning_role,learning_position'],
            'links.*.id' => ['required', 'integer', 'min:1', 'distinct'],
            'links.*.learning_role' => ['required', Rule::in(CurriculumStore::LEARNING_ROLES)],
            'links.*.learning_position' => ['required', 'integer', 'between:0,65535'],
        ]);
        $data = $request->all();
        $id = $exercise->exists ? $exercise->id : 'einheit-'.Str::lower((string) Str::ulid());
        $row = ExerciseInput::row([...$data, 'id' => $id]);
        if ($row['exam_section'] === null) {
            throw ValidationException::withMessages(['exam_section' => 'Wähle einen Prüfungsbereich.']);
        }

        $links = collect($form['links'])->keyBy('id');
        DB::transaction(function () use ($request, $exercise, $id, $row, $form, $links): void {
            $current = $exercise->exists ? LearningExercise::query()->lockForUpdate()->findOrFail($id) : $exercise;
            if ($current->exists && $this->revision($current) !== ($form['revision'] ?? null)) {
                throw ValidationException::withMessages(['revision' => 'Die Einheit oder ihre Zuordnung wurde geändert. Lade die Seite neu.']);
            }

            $current->forceFill([...$row, 'content' => json_decode($row['content'], true, flags: JSON_THROW_ON_ERROR)]);
            if (! $current->exists) {
                $current->published = false;
            }
            $current->save();

            $editable = $this->objectives($request);
            $previous = (clone $editable)->join('curriculum_objective_exercise as link', 'link.objective_id', '=', 'o.id')
                ->where('link.exercise_id', $id)->pluck('o.curriculum_id', 'o.id');
            $selected = $editable->whereIn('o.id', $links->keys())->pluck('o.curriculum_id', 'o.id');
            if ($selected->count() !== $links->count()) {
                throw ValidationException::withMessages(['links' => 'Mindestens ein Lernziel ist nicht bearbeitbar.']);
            }

            foreach ($previous->diffKeys($selected) as $goal => $plan) {
                $this->curricula->setLink($request->user(), $plan, [
                    'objective_id' => $goal, 'target' => 'exercise', 'exercise_id' => $id, 'linked' => false,
                ]);
            }
            foreach ($selected as $goal => $plan) {
                $this->curricula->setLink($request->user(), $plan, [
                    'objective_id' => $goal, 'target' => 'exercise', 'exercise_id' => $id, 'linked' => true,
                    'learning_role' => $links[$goal]['learning_role'],
                    'learning_position' => $links[$goal]['learning_position'],
                ]);
            }
        });

        return to_route('admin.learning-content.edit', $id);
    }

    private function objectives(Request $request): \Illuminate\Database\Query\Builder
    {
        return DB::table('curriculum_objectives as o')->join('curricula as c', 'c.id', '=', 'o.curriculum_id')
            ->where(fn ($builder) => $builder->where('c.shared', true)->orWhere('c.user_id', $request->user()->id));
    }

    private function revision(LearningExercise $exercise): string
    {
        $links = DB::table('curriculum_objective_exercise')->where('exercise_id', $exercise->id)
            ->orderBy('objective_id')->get(['objective_id', 'learning_role', 'learning_position']);
        return hash('sha256', json_encode([$exercise->getAttributes(), $links], JSON_THROW_ON_ERROR));
    }
}
