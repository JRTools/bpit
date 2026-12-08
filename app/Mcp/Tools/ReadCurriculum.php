<?php

namespace App\Mcp\Tools;

use App\Learning\CurriculumStore;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('read_curriculum')]
#[Description('Liest Gliederung, Lernziele, verknüpfte Inhalte und Abdeckung. Optional nur Lernziele eines Gliederungspunkts oder Inhalte eines Lernziels abrufen.')]
class ReadCurriculum extends Tool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'curriculum_id' => $schema->integer()->required(),
            'item_id' => $schema->integer(),
            'objective_id' => $schema->integer(),
        ];
    }

    public function handle(Request $request, CurriculumStore $store): ResponseFactory
    {
        $user = $request->user('api');
        abort_unless($user instanceof User, 403);
        $data = $request->validate([
            'curriculum_id' => ['required', 'integer', 'min:1'],
            'item_id' => ['sometimes', 'required', 'integer', 'min:1', 'prohibits:objective_id'],
            'objective_id' => ['sometimes', 'required', 'integer', 'min:1'],
        ]);
        $plan = $store->read($user, (int) $data['curriculum_id']);
        $objectives = collect($plan['objectives']);

        if (isset($data['item_id'])) {
            $item = collect($plan['items'])->firstWhere('id', (int) $data['item_id']);
            return $item
                ? Response::structured(['item' => $item, 'objectives' => $objectives->filter(fn (array $goal) => in_array($goal['id'], $item['objective_ids']) || in_array($goal['parent_objective_id'], $item['objective_ids']))->values()->all()])
                : Response::make(Response::error('Gliederungspunkt im Lehrplan nicht gefunden.'));
        }

        if (isset($data['objective_id'])) {
            $objective = $objectives->firstWhere('id', (int) $data['objective_id']);
            return $objective
                ? Response::structured([
                    ...$objective,
                    'details' => $objectives->where('parent_objective_id', (int) $data['objective_id'])->values()->all(),
                ])
                : Response::make(Response::error('Lernziel im Lehrplan nicht gefunden.'));
        }

        return Response::structured($plan);
    }
}
