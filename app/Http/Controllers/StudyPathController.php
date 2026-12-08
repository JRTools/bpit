<?php

namespace App\Http\Controllers;

use App\Learning\CurriculumStore;
use App\Learning\LearningAnswers;
use App\Models\LearningExercise;
use App\Models\StudyPath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StudyPathController extends Controller
{
    public function index(Request $request, LearningPathController $legacy, CurriculumStore $curricula): Response
    {
        if ($request->hasAny(['plan', 'goal', 'exercise'])) {
            return $legacy($request, $curricula);
        }

        return Inertia::render('study/Index', [
            'paths' => StudyPath::query()->availableTo($request->user())->orderBy('title')
                ->get(['id', 'title', 'description']),
        ]);
    }

    public function show(Request $request, StudyPath $studyPath, ?string $step = null): Response
    {
        $this->authorizePath($request, $studyPath);
        $ids = collect($studyPath->sections)->pluck('steps')->collapse()->pluck('exercise_id')->filter()->unique()->values();
        $exercises = LearningExercise::query()->visibleForTrack($request->user()->specialization)
            ->whereKey($ids->all())->get()->keyBy('id');

        $sections = collect($studyPath->sections)->map(function (array $section) use ($exercises): array {
            $section['steps'] = array_values(array_filter($section['steps'], fn (array $entry) => $entry['exercise_id'] === null
                || $exercises->has($entry['exercise_id'])));

            return $section;
        })->filter(fn (array $section) => $section['steps'] !== [])->values();

        $steps = $sections->pluck('steps')->collapse()->values();
        $index = $step === null ? 0 : $steps->search(fn (array $entry) => $entry['key'] === $step);
        abort_if($index === false, 404);
        $current = $steps->get($index);
        $exercise = $current && $current['exercise_id'] !== null ? $exercises->get($current['exercise_id']) : null;

        return Inertia::render('study/Show', [
            'path' => $studyPath->only('id', 'title', 'description'),
            'sections' => $sections->map(fn (array $section) => [
                'title' => $section['title'],
                'steps' => array_map(fn (array $entry) => ['key' => $entry['key'], 'title' => $entry['title']], $section['steps']),
            ]),
            'step' => $current,
            'previous' => $steps->get($index - 1)['key'] ?? null,
            'next' => $steps->get($index + 1)['key'] ?? null,
            'exercise' => $exercise?->learnerContent(),
            'answer' => $exercise ? (DB::table('learning_answers')->where('user_id', $request->user()->id)
                ->where('exercise', $exercise->id)->value('answer') ?? '') : '',
        ]);
    }

    public function saveAnswer(Request $request, StudyPath $studyPath, string $step, string $exercise): RedirectResponse
    {
        $this->authorizePath($request, $studyPath);
        $entry = collect($studyPath->sections)->pluck('steps')->collapse()->firstWhere('key', $step);
        abort_unless($entry && $entry['exercise_id'] === $exercise, 404);
        abort_unless(LearningExercise::query()->visibleForTrack($request->user()->specialization)->whereKey($exercise)->exists(), 404);

        LearningAnswers::save($request, $request->user(), $exercise);

        return to_route('study.show', [$studyPath, $step]);
    }

    private function authorizePath(Request $request, StudyPath $path): void
    {
        abort_unless(StudyPath::query()->availableTo($request->user())->whereKey($path->id)->exists(), 404);
    }
}
