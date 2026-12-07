<?php

namespace App\Mcp\Tools;

use App\Learning\ExerciseInput;
use App\Models\LearningExercise;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('save_learning_exercise')]
#[Description('Legt einen Entwurf an oder ersetzt den vollständigen Inhalt einer vorhandenen Lerneinheit. Änderungen an veröffentlichten Einheiten werden direkt wirksam.')]
class SaveLearningExercise extends Tool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('Stabile ID in Kleinbuchstaben, etwa modul-1-v1.')->required(),
            'track' => $schema->string()->enum([...array_keys(config('learning.tracks')), 'common'])
                ->description('common steht für gemeinsame Inhalte.')->required(),
            'position' => $schema->integer()->description('Sortierposition von 0 bis 65535.')->required(),
            'content' => $schema->object([
                'title' => $schema->string()->required(),
                'prompt' => $schema->string()->required(),
                'goal' => $schema->string(),
                'reference' => $schema->string(),
                'reference_url' => $schema->string(),
                'case' => $schema->string(),
                'explanation' => $schema->array()->items($schema->string()),
                'example' => $schema->string(),
                'hint' => $schema->string(),
                'criteria' => $schema->array()->items($schema->string()),
                'solution' => $schema->string(),
            ])->required(),
        ];
    }

    public function handle(Request $request): ResponseFactory
    {
        $data = $request->all();

        if (($data['track'] ?? null) === 'common') {
            $data['track'] = null;
        }

        $row = ExerciseInput::row($data);
        LearningExercise::upsert(
            [[...$row, 'published' => false]],
            ['id'],
            ['track', 'position', 'content'],
        );

        return Response::structured(['id' => $row['id'], 'saved' => true]);
    }
}
