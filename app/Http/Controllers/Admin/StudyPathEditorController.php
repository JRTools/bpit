<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Learning\StudyPathEditor;
use App\Models\LearningExercise;
use App\Models\StudyPath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudyPathEditorController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/StudyPaths', [
            'paths' => StudyPath::query()->orderBy('title')->get(['id', 'title', 'track', 'published']),
            'tracks' => config('learning.tracks'),
        ]);
    }

    public function edit(?StudyPath $studyPath = null): Response
    {
        return Inertia::render('admin/StudyPathEditor', [
            'path' => $studyPath,
            'tracks' => config('learning.tracks'),
            'exercises' => LearningExercise::query()->orderBy('position')->orderBy('id')->get()->map(
                fn (LearningExercise $exercise) => [
                    'id' => $exercise->id,
                    'title' => $exercise->content['title'],
                    'track' => $exercise->track,
                    'published' => $exercise->published,
                ],
            ),
        ]);
    }

    public function store(Request $request, StudyPathEditor $editor): RedirectResponse
    {
        return to_route('admin.study-paths.edit', $editor->save(new StudyPath, $request->all()));
    }

    public function update(Request $request, StudyPath $studyPath, StudyPathEditor $editor): RedirectResponse
    {
        return to_route('admin.study-paths.edit', $editor->save($studyPath, $request->all()));
    }
}
