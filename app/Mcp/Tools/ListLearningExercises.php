<?php

namespace App\Mcp\Tools;

use App\Models\LearningExercise;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('list_learning_exercises')]
#[Description('Listet Lerneinheiten mit ID, Titel, Vertiefung und Veröffentlichungsstatus. Ohne Filter werden auch gemeinsame Inhalte und Entwürfe angezeigt.')]
class ListLearningExercises extends Tool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'track' => $schema->string()->enum([...array_keys(config('learning.tracks')), 'common']),
            'page' => $schema->integer()->description('Seitennummer ab 1.'),
        ];
    }

    public function handle(Request $request): ResponseFactory
    {
        $data = $request->validate([
            'track' => ['sometimes', Rule::in([...array_keys(config('learning.tracks')), 'common'])],
            'page' => ['sometimes', 'integer', 'between:1,10000'],
        ]);
        $query = LearningExercise::query()->orderBy('position')->orderBy('id');

        if (isset($data['track'])) {
            $query->where('track', $data['track'] === 'common' ? null : $data['track']);
        }

        $page = $query->paginate(30, ['id', 'track', 'exam_section', 'position', 'published', 'content'], 'page', $data['page'] ?? 1);

        return Response::structured([
            'tracks' => config('learning.tracks'),
            'exam_areas' => \App\Learning\ExamStructure::areas(),
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'exercises' => $page->getCollection()->map(fn (LearningExercise $exercise) => [
                'id' => $exercise->id,
                'track' => $exercise->track,
                'exam_section' => $exercise->exam_section,
                'position' => $exercise->position,
                'published' => $exercise->published,
                'title' => $exercise->content['title'],
            ])->all(),
        ]);
    }
}
