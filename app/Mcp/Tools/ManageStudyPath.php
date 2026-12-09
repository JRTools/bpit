<?php

namespace App\Mcp\Tools;

use App\Learning\StudyPathEditor;
use App\Models\StudyPath;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('manage_study_path')]
#[Description('Listet, liest und speichert eigenständige Lernpfade. Beim Speichern wird der gesamte Pfad inklusive Reihenfolge ersetzt. Vorhandene Schritt-UUIDs beibehalten. set_publication ändert nur die Freigabe.')]
class ManageStudyPath extends Tool
{
    private const ACTIONS = ['list', 'read', 'save', 'set_publication'];

    public function schema(JsonSchema $schema): array
    {
        $step = [
            'key' => $schema->string()->description('Stabile UUID des Lernschritts.')->required(),
            'title' => $schema->string()->required(),
            'exercise_id' => $schema->string()->nullable()->description('ID einer vorhandenen Lerneinheit. Bei Textschritten weglassen.'),
            'intro' => $schema->string()->nullable()->description('Einführender Text oder Übergang als HTML.'),
            'transfer' => $schema->string()->nullable()->description('Transfer oder Ausblick als HTML.'),
        ];

        return [
            'action' => $schema->string()->enum(self::ACTIONS)->required(),
            'id' => $schema->integer(),
            'title' => $schema->string(),
            'description' => $schema->string()->nullable(),
            'track' => $schema->string()->enum(array_keys(config('learning.tracks')))->nullable(),
            'published' => $schema->boolean(),
            'sections' => $schema->array()->items($schema->object([
                'title' => $schema->string()->required(),
                'steps' => $schema->array()->items($schema->object([
                    ...$step,
                    'children' => $schema->array()->items($schema->object($step))
                        ->description('Optionale Unteraufgaben dieser Aufgabe in Lernreihenfolge.'),
                ]))->required(),
            ])),
        ];
    }

    public function handle(Request $request, StudyPathEditor $editor): ResponseFactory
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(self::ACTIONS)],
            'id' => ['required_if:action,read,set_publication', 'integer', 'min:1'],
        ]);

        if ($data['action'] === 'list') {
            return Response::structured(['paths' => StudyPath::query()->orderBy('title')
                ->get(['id', 'title', 'description', 'track', 'published'])->toArray()]);
        }

        $path = isset($data['id']) ? StudyPath::query()->find($data['id']) : new StudyPath;

        if (! $path) {
            return Response::make(Response::error('Lernpfad nicht gefunden.'));
        }

        if ($data['action'] === 'read') {
            return Response::structured($path->toArray());
        }

        if ($data['action'] === 'set_publication') {
            $publication = $request->validate(['published' => ['required', 'boolean']]);

            return Response::structured($editor->setPublication($path, (bool) $publication['published'])->toArray());
        }

        return Response::structured($editor->save($path, $request->all())->toArray());
    }
}
