<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LearningExercise;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            ]);

        return Inertia::render('admin/LearningContentIndex', ['exercises' => $exercises]);
    }

    public function show(LearningExercise $exercise): Response
    {
        return Inertia::render('admin/LearningContentReview', [
            'id' => $exercise->id,
            'area' => config('learning.tracks')[$exercise->track] ?? 'Gemeinsame Inhalte',
            'published' => $exercise->published,
            'exercise' => $exercise->learnerContent(),
            'revision' => $this->revision($exercise),
        ]);
    }

    public function updatePublication(Request $request, LearningExercise $exercise): RedirectResponse
    {
        $input = $request->validate([
            'published' => ['required', 'boolean'],
            'revision' => ['required', 'string', 'size:64'],
        ]);

        DB::transaction(function () use ($exercise, $input): void {
            $current = LearningExercise::query()->lockForUpdate()->findOrFail($exercise->id);

            if ($this->revision($current) !== $input['revision']) {
                throw ValidationException::withMessages([
                    'revision' => 'Die Einheit wurde seit dem Öffnen geändert. Prüfe die aktuelle Fassung erneut.',
                ]);
            }

            $current->published = (bool) $input['published'];
            $current->save();
        });

        return to_route('admin.learning-content.show', $exercise);
    }

    private function revision(LearningExercise $exercise): string
    {
        return hash('sha256', json_encode(
            $exercise->only(['id', 'track', 'position', 'published', 'content']),
            JSON_THROW_ON_ERROR,
        ));
    }
}
