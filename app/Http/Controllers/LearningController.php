<?php

namespace App\Http\Controllers;

use App\Learning\ExamStructure;
use App\Models\LearningExercise;
use Illuminate\Database\Eloquent\Builder;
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
        $exercises = $this->visibleExercises($active)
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
        abort_unless($this->visibleExercises($request->user()->specialization)->whereKey($exercise)->exists(), 404);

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

    /** @return Builder<LearningExercise> */
    private function visibleExercises(?string $track): Builder
    {
        return LearningExercise::query()
            ->where('published', true)
            ->whereNotNull('exam_section')
            ->where(fn (Builder $query) => $query->whereNull('track')->orWhere('track', $track));
    }
}
