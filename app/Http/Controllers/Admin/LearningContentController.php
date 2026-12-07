<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Learning\ExamStructure;
use App\Models\LearningExercise;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LearningContentController extends Controller
{
    public function index(): Response
    {
        $tracks = config('learning.tracks');

        $exercises = LearningExercise::query()
            ->orderBy('published')
            ->orderBy('position')
            ->orderBy('id')
            ->paginate(25)
            ->through(fn (LearningExercise $exercise) => [
                'id' => $exercise->id,
                'title' => $exercise->content['title'],
                'area' => $tracks[$exercise->track] ?? 'Gemeinsame Inhalte',
                'published' => $exercise->published,
                'examArea' => ExamStructure::areas()[$exercise->exam_section]['title'] ?? null,
            ]);

        return Inertia::render('admin/LearningContentIndex', ['exercises' => $exercises]);
    }

    public function show(LearningExercise $exercise): Response
    {
        $areas = $this->availableAreas($exercise);

        return Inertia::render('admin/LearningContentReview', [
            'id' => $exercise->id,
            'area' => config('learning.tracks')[$exercise->track] ?? 'Gemeinsame Inhalte',
            'published' => $exercise->published,
            'exercise' => $exercise->learnerContent(),
            'revision' => $this->revision($exercise),
            'examAreas' => array_values(array_map(
                fn (int $section, array $area) => ['section' => $section, 'title' => $area['title']],
                array_keys($areas),
                array_values($areas),
            )),
        ]);
    }

    public function updatePublication(Request $request, LearningExercise $exercise): RedirectResponse
    {
        $input = $request->validate([
            'published' => ['required', 'boolean'],
            'exam_section' => ['sometimes', 'required', 'integer', Rule::in(array_keys($this->availableAreas($exercise)))],
            'revision' => ['required', 'string', 'size:64'],
        ]);

        DB::transaction(function () use ($exercise, $input): void {
            $current = LearningExercise::query()->lockForUpdate()->findOrFail($exercise->id);

            if ($this->revision($current) !== $input['revision']) {
                throw ValidationException::withMessages([
                    'revision' => 'Die Einheit wurde seit dem Öffnen geändert. Prüfe die aktuelle Fassung erneut.',
                ]);
            }

            $current->exam_section = isset($input['exam_section']) ? (int) $input['exam_section'] : $current->exam_section;
            if ($input['published'] && $current->exam_section === null) {
                throw ValidationException::withMessages([
                    'exam_section' => 'Wähle vor der Veröffentlichung einen Prüfungsbereich.',
                ]);
            }

            $current->published = (bool) $input['published'];
            $current->save();
        });

        return to_route('admin.learning-content.show', $exercise);
    }

    /** @return array<int, array{title: string, track?: string}> */
    private function availableAreas(LearningExercise $exercise): array
    {
        return array_filter(ExamStructure::areas(), fn (array $area) =>
            ! isset($area['track']) || $area['track'] === $exercise->track);
    }

    private function revision(LearningExercise $exercise): string
    {
        return hash('sha256', json_encode(
            $exercise->only(['id', 'track', 'exam_section', 'position', 'published', 'content']),
            JSON_THROW_ON_ERROR,
        ));
    }
}
