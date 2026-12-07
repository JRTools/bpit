<?php

namespace App\Mcp\Tools;

use App\Models\LearningExercise;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('get_learning_exercise')]
#[Description('Liest den vollständigen Inhalt einer Lerneinheit einschließlich Lösung und Bewertungsraster.')]
class GetLearningExercise extends Tool
{
    public function schema(JsonSchema $schema): array
    {
        return ['id' => $schema->string()->required()];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate(['id' => ['required', 'string', 'max:80']]);
        $exercise = LearningExercise::find($data['id']);

        return $exercise
            ? Response::structured($exercise->only(['id', 'track', 'exam_section', 'position', 'published', 'content']))
            : Response::error('Lerneinheit nicht gefunden.');
    }
}
