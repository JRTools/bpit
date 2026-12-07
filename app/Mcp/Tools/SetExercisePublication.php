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

#[Name('set_exercise_publication')]
#[Description('Veröffentlicht eine Lerneinheit oder nimmt sie aus dem Lernpfad. Gespeicherte Antworten bleiben erhalten.')]
class SetExercisePublication extends Tool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'published' => $schema->boolean()->required(),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate([
            'id' => ['required', 'string', 'max:80'],
            'published' => ['required', 'boolean'],
        ]);
        $exercise = LearningExercise::find($data['id']);

        if (! $exercise) {
            return Response::error('Lerneinheit nicht gefunden.');
        }

        if ($data['published'] && $exercise->exam_section === null) {
            return Response::error('Ordne die Einheit vor der Veröffentlichung einem Prüfungsbereich zu.');
        }

        $exercise->published = (bool) $data['published'];
        $exercise->save();

        return Response::structured(['id' => $exercise->id, 'published' => $exercise->published]);
    }
}
