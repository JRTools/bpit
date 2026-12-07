<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LearningController extends Controller
{
    public function show(Request $request): Response
    {
        $tracks = config('learning.tracks');
        $active = $request->user()->specialization;
        $exercises = array_filter(
            config('learning.exercises'),
            fn (array $exercise) => $exercise['track'] === null || $exercise['track'] === $active,
        );

        return Inertia::render('Dashboard', [
            'tracks' => $tracks,
            'activeTrack' => $active,
            'exercises' => $exercises,
            'answers' => DB::table('learning_answers')
                ->where('user_id', $request->user()->id)
                ->whereIn('exercise', array_keys($exercises))
                ->pluck('answer', 'exercise'),
        ]);
    }

    public function selectTrack(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'track' => ['present', 'nullable', Rule::in(array_keys(config('learning.tracks')))],
        ]);

        $request->user()->forceFill(['specialization' => $data['track']])->save();

        return to_route('dashboard');
    }

    public function saveAnswer(Request $request, string $exercise): RedirectResponse
    {
        $definition = config('learning.exercises')[$exercise] ?? null;
        abort_unless($definition && ($definition['track'] === null
            || $definition['track'] === $request->user()->specialization), 404);

        $data = $request->validate(['answer' => ['present', 'nullable', 'string', 'max:10000']]);
        $now = now();

        DB::table('learning_answers')->upsert([[
            'user_id' => $request->user()->id,
            'exercise' => $exercise,
            'answer' => $data['answer'] ?? '',
            'created_at' => $now,
            'updated_at' => $now,
        ]], ['user_id', 'exercise'], ['answer', 'updated_at']);

        return to_route('dashboard');
    }
}
