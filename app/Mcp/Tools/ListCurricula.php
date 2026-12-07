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

#[Name('list_curricula')]
#[Description('Listet eigene und gemeinsam sichtbare BPIT-Lehrpläne mit ihren IDs.')]
class ListCurricula extends Tool
{
    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function handle(Request $request, CurriculumStore $store): ResponseFactory
    {
        $user = $request->user('api');
        abort_unless($user instanceof User, 403);

        return Response::structured(['curricula' => $store->list($user)]);
    }
}
