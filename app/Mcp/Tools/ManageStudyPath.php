<?php

namespace App\Mcp\Tools;

use App\Learning\StudyPathEditor;
use App\Models\StudyPath;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;

class ManageStudyPath extends Tool
{
    protected string $description = 'Listet, liest und speichert eigenständige Lernpfade. Beim Speichern wird der gesamte Pfad inklusive Reihenfolge ersetzt. Vorhandene Schritt-UUIDs beibehalten. Neue Pfade zunächst als Entwurf speichern.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()->enum(['list', 'read', 'save'])->required(),
            'id' => $schema->integer(),
            'title' => $schema->string(),
            'description' => $schema->string()->nullable(),
            'track' => $schema->string()->enum(array_keys(config('learning.tracks')))->nullable(),
            'published' => $schema->boolean(),
            'sections' => $schema->array()->items($schema->object([
                'title' => $schema->string()->required(),
                'steps' => $schema->array()->items($schema->object([
                    'key' => $schema->string()->description('Stabile UUID des Lernschritts.')->required(),
                    'title' => $schema->string()->required(),
                    'exercise_id' => $schema->string()->nullable()->description('ID einer vorhandenen Lerneinheit. Bei Textschritten weglassen.'),
                    'intro' => $schema->string()->nullable()->description('Einführender Text oder Übergang als HTML.'),
                    'transfer' => $schema->string()->nullable()->description('Transfer oder Ausblick als HTML.'),
                ]))->required(),
            ])),
        ];
    }

    public function handle(Request $request, StudyPathEditor $editor): ResponseFactory
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['list', 'read', 'save'])],
            'id' => ['required_if:action,read', 'sometimes', 'integer', 'min:1'],
        ]);

        if ($data['action'] === 'list') {
            return Response::structured(['paths' => StudyPath::query()->orderBy('title')
                ->get(['id', 'title', 'description', 'track', 'published'])->toArray()]);
        }

        $path = isset($data['id']) ? StudyPath::query()->find($data['id']) : new StudyPath;

        if (! $path || ($data['action'] === 'read' && ! $path->exists)) {
            return Response::error('Lernpfad nicht gefunden.');
        }

        if ($data['action'] === 'read') {
            return Response::structured($path->toArray());
        }

        return Response::structured($editor->save($path, $request->all())->toArray());
    }
}
