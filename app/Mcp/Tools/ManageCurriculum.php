<?php

namespace App\Mcp\Tools;

use App\Learning\CurriculumStore;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('manage_curriculum')]
#[Description('Legt Lehrpläne, Gliederungspunkte und Lernziele an oder bearbeitet sie. Verknüpft bestehende Lernziele mit Gliederungspunkten oder Lerneinheiten und löst Zuordnungen.')]
class ManageCurriculum extends Tool
{
    private const ACTIONS = ['save_plan', 'save_item', 'save_objective', 'set_link'];

    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()->enum(self::ACTIONS)->required(),
            'curriculum_id' => $schema->integer()->description('Für alle Aktionen außer save_plan.'),
            'id' => $schema->integer()->description('Bei Änderungen die ID des Lehrplans, Gliederungspunkts oder Lernziels. Bei Neuanlage weglassen.'),
            'title' => $schema->string()->description('Titel für save_plan und save_item.'),
            'description' => $schema->string()->description('Beschreibung des Lehrplans.'),
            'shared' => $schema->boolean()->description('Macht einen Lehrplan für angemeldete Lernende sichtbar.'),
            'parent_id' => $schema->integer()->description('Übergeordneter Punkt bei Anlage eines Gliederungspunkts.'),
            'reference' => $schema->string()->description('Offizieller Bezug eines Gliederungspunkts.'),
            'position' => $schema->integer()->description('Sortierposition unter Geschwisterpunkten.'),
            'objective' => $schema->string()->description('Überprüfbares Lernziel für save_objective.'),
            'parent_objective_id' => $schema->integer()->nullable()->description('Übergeordnetes Lernziel für save_objective. Null macht das Ziel eigenständig.'),
            'source' => $schema->string()->nullable()->description('Quelle einschließlich Band oder Ausgabe, etwa DIHK Softwareentwicklung 2025. Bei wiederholtem Import dieselbe Quellenbezeichnung verwenden.'),
            'source_reference' => $schema->string()->nullable()->description('Eindeutige Fundstelle innerhalb der Quelle. Quelle und Fundstelle identifizieren einen Import auch ohne ID.'),
            'competency_level' => $schema->string()->nullable()->description('Erwartetes Kompetenzniveau, sofern die Quelle es nennt.'),
            'item_id' => $schema->integer()->description('Punkt, dem das Lernziel zugeordnet wird.'),
            'objective_id' => $schema->integer()->description('Lernziel für set_link.'),
            'target' => $schema->string()->enum(['item', 'exercise'])->description('Art der Verknüpfung für set_link.'),
            'exercise_id' => $schema->string()->description('ID aus list_learning_exercises bei target=exercise.'),
            'learning_role' => $schema->string()->enum(CurriculumStore::LEARNING_ROLES)->description('Didaktische Rolle der Lerneinheit in diesem Lernziel.'),
            'learning_position' => $schema->integer()->description('Reihenfolge der Lerneinheit innerhalb ihrer Rolle.'),
            'linked' => $schema->boolean()->description('true legt die Verknüpfung an, false löst sie.'),
        ];
    }

    public function handle(Request $request, CurriculumStore $store): ResponseFactory
    {
        $user = $request->user('api');
        abort_unless($user instanceof User, 403);
        $data = $request->validate([
            'action' => ['required', Rule::in(self::ACTIONS)],
            'curriculum_id' => ['required_unless:action,save_plan', 'integer', 'min:1'],
        ]);
        $input = Arr::except($request->all(), ['action', 'curriculum_id']);
        $plan = (int) ($data['curriculum_id'] ?? 0);

        return match ($data['action']) {
            'save_plan' => Response::structured(['curriculum_id' => $store->savePlan($user, $input)]),
            'save_item' => Response::structured(['item_id' => $store->saveItem($user, $plan, $input)]),
            'save_objective' => Response::structured(['objective_id' => $store->saveObjective($user, $plan, $input)]),
            'set_link' => $this->setLink($store, $user, $plan, $input),
        };
    }

    /** @param array<string, mixed> $input */
    private function setLink(CurriculumStore $store, User $user, int $plan, array $input): ResponseFactory
    {
        $store->setLink($user, $plan, $input);

        return Response::structured(['updated' => true]);
    }
}
