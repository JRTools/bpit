<?php

namespace App\Http\Controllers;

use App\Learning\ExamStructure;
use App\Learning\LearningAnswers;
use App\Models\LearningExercise;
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
        $exercises = LearningExercise::query()->visibleForTrack($active)
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (LearningExercise $exercise) => [$exercise->id => $exercise->learnerContent()]);

        return Inertia::render('Dashboard', [
            'tracks' => $tracks,
            'activeTrack' => $active,
            'examParts' => ExamStructure::partsForTrack($active),
            'exercises' => $exercises,
            'answers' => DB::table('learning_answers')
                ->where('user_id', $request->user()->id)
                ->whereIn('exercise', $exercises->keys()->all())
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
        abort_unless(LearningExercise::query()->visibleForTrack($request->user()->specialization)->whereKey($exercise)->exists(), 404);

        LearningAnswers::save($request, $request->user(), $exercise);

        return to_route('dashboard');
    }
}
