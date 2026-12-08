<?php

namespace App\Http\Controllers;

use App\Learning\CurriculumStore;
use App\Learning\ExamStructure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class LearningPathController extends Controller
{
    public function __invoke(Request $request, CurriculumStore $curricula): Response
    {
        $data = $request->validate([
            'plan' => ['sometimes', 'integer', 'min:1'],
            'goal' => ['sometimes', 'integer', 'min:1'],
            'exercise' => ['sometimes', 'string', 'max:80'],
        ]);
        $user = $request->user();
        $plans = $curricula->list($user);
        $id = (int) ($data['plan'] ?? $plans[0]['id'] ?? 0);
        $plan = $id ? $curricula->read($user, $id) : null;

        $goals = collect($plan['objectives'] ?? [])->map(function (array $goal) use ($user): array {
            $goal['exercises'] = array_values(array_filter($goal['exercises'], fn (array $exercise) => $exercise['published']
                && ($exercise['track'] === null || $exercise['track'] === $user->specialization)));

            return $goal;
        });
        $goal = isset($data['goal']) ? $goals->firstWhere('id', (int) $data['goal']) : null;
        abort_if(isset($data['goal']) && ! $goal, 404);

        $exercise = null;
        $answer = '';
        if (isset($data['exercise'])) {
            abort_unless($goal && collect($goal['exercises'])->contains('id', $data['exercise']), 404);
            $exercise = $curricula->publishedExercise($user, $id, $data['exercise']);
            $answer = DB::table('learning_answers')->where('user_id', $user->id)
                ->where('exercise', $data['exercise'])->value('answer') ?? '';
        }

        return Inertia::render('curricula/Learn', [
            'plans' => $plans,
            'activeSection' => ExamStructure::areaForTrack($user->specialization),
            'plan' => $plan ? ['id' => $plan['id'], 'title' => $plan['title'], 'items' => $plan['items']] : null,
            'goals' => $goals->map(fn (array $entry) => array_intersect_key($entry, array_flip([
                'id', 'objective', 'parent_objective_id', 'source_reference',
            ])))->values()->all(),
            'goal' => $goal,
            'exercise' => $exercise,
            'answer' => $answer,
        ]);
    }
}
