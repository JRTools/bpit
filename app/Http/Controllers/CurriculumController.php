<?php

namespace App\Http\Controllers;

use App\Learning\CurriculumStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CurriculumController extends Controller
{
    public function __construct(private CurriculumStore $curricula) {}

    public function index(Request $request): Response
    {
        return Inertia::render('curricula/Index', [
            'plans' => $this->curricula->list($request->user()),
            'canShare' => $request->user()->is_admin === true,
        ]);
    }

    public function show(Request $request, int $curriculum): Response
    {
        $user = $request->user();
        $plan = $this->curricula->read($user, $curriculum);

        return Inertia::render('curricula/Show', [
            'plan' => $plan,
            'availableExercises' => Inertia::optional(fn () => $plan['editable']
                ? $this->curricula->availableExercises($user, $curriculum)
                : []),
        ]);
    }

    public function savePlan(Request $request): RedirectResponse
    {
        return to_route('curricula.show', $this->curricula->savePlan($request->user(), $request->all()));
    }

    public function saveItem(Request $request, int $curriculum): RedirectResponse
    {
        $this->curricula->saveItem($request->user(), $curriculum, $request->all());

        return to_route('curricula.show', $curriculum);
    }

    public function saveObjective(Request $request, int $curriculum): RedirectResponse
    {
        $this->curricula->saveObjective($request->user(), $curriculum, $request->all());

        return to_route('curricula.show', $curriculum);
    }

    public function setLink(Request $request, int $curriculum): RedirectResponse
    {
        $this->curricula->setLink($request->user(), $curriculum, $request->all());

        return to_route('curricula.show', $curriculum);
    }

    public function exercise(Request $request, int $curriculum, string $exercise): Response
    {
        $user = $request->user();
        $content = $this->curricula->publishedExercise($user, $curriculum, $exercise);
        $answer = DB::table('learning_answers')->where('user_id', $user->id)->where('exercise', $exercise)->value('answer');

        return Inertia::render('curricula/Exercise', [
            'curriculum' => $curriculum,
            'exercise' => $content,
            'answer' => $answer ?? '',
        ]);
    }

    public function saveAnswer(Request $request, int $curriculum, string $exercise): RedirectResponse
    {
        $user = $request->user();
        $content = $this->curricula->publishedExercise($user, $curriculum, $exercise);
        $goal = null;
        if ($request->routeIs('learn.answers')) {
            $goal = $request->validate(['goal' => ['required', 'integer', 'min:1']])['goal'];
            abort_unless($content['track'] === null || $content['track'] === $user->specialization, 404);
            abort_unless(DB::table('curriculum_objective_exercise')
                ->join('curriculum_objectives', 'curriculum_objectives.id', '=', 'curriculum_objective_exercise.objective_id')
                ->where('curriculum_id', $curriculum)->where('objective_id', $goal)->where('exercise_id', $exercise)->exists(), 404);
        }
        $data = $request->validate(['answer' => ['present', 'nullable', 'string', 'max:10000']]);
        $now = now();

        DB::table('learning_answers')->upsert([[
            'user_id' => $user->id,
            'exercise' => $exercise,
            'answer' => $data['answer'] ?? '',
            'created_at' => $now,
            'updated_at' => $now,
        ]], ['user_id', 'exercise'], ['answer', 'updated_at']);

        return $goal === null
            ? to_route('curricula.exercise', [$curriculum, $exercise])
            : to_route('learn', ['plan' => $curriculum, 'goal' => $goal, 'exercise' => $exercise]);
    }
}
