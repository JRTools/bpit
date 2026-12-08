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
            'exam_section' => $schema->integer()->description('Paragraf des Prüfungsbereichs (§§ 8 bis 18). Bei gemeinsamen Inhalten erforderlich. Ohne Angabe bleibt eine bestehende Zuordnung erhalten.'),
            'position' => $schema->integer()->description('Sortierposition von 0 bis 65535.')->required(),
            'content' => $schema->object([
                'title' => $schema->string()->required(),
                'prompt' => $schema->string()->required(),
                'prompt_html' => $schema->string(),
                'goal' => $schema->string(),
                'reference' => $schema->string(),
                'reference_url' => $schema->string(),
                'case' => $schema->string(),
                'explanation' => $schema->array()->items($schema->string()),
                'example' => $schema->string(),
                'hint' => $schema->string(),
                'criteria' => $schema->array()->items($schema->string()),
                'blocks' => $schema->array()->items($schema->object([
                    'type' => $schema->string()->enum(['case', 'explanation', 'comparison', 'diagram', 'timeline', 'task', 'rubric'])->required(),
                    'title' => $schema->string()->required(),
                    'text' => $schema->string()->nullable()->description('Beim Typ diagram die Mermaid-Definition ohne Direktiven oder Frontmatter.')->required(),
                    'html' => $schema->string()->nullable()->description('Beim Typ diagram die beschreibende Textalternative als HTML.'),
                ])),
                'solution' => $schema->string(),
                'formatted' => $schema->object([
                    'goal' => $schema->string()->nullable(),
                    'case' => $schema->string()->nullable(),
                    'explanation' => $schema->string()->nullable(),
                    'example' => $schema->string()->nullable(),
                    'hint' => $schema->string()->nullable(),
                    'criteria' => $schema->array()->items($schema->string()->nullable()),
                    'solution' => $schema->string()->nullable(),
                ])->description('Optionales HTML. Klartextfelder als Rückfall beibehalten, Kriterien in derselben Reihenfolge.'),
            ])->required(),
        ];
    }

    public function handle(Request $request): ResponseFactory
    {
        $data = $request->all();

        if (($data['track'] ?? null) === 'common') {
            $data['track'] = null;
        }

        if (! array_key_exists('exam_section', $data)) {
            $id = $request->validate(['id' => ExerciseInput::rules()['id']])['id'];
            $known = LearningExercise::find($id);
            if ($known?->track === ($data['track'] ?? null)) {
                $data['exam_section'] = $known?->exam_section;
            }
        }

        $row = ExerciseInput::row($data);
        if ($row['exam_section'] === null) {
            return Response::make(Response::error('Wähle für diese Lerneinheit einen Prüfungsbereich (exam_section).'));
        }
        LearningExercise::upsert(
            [[...$row, 'published' => false]],
            ['id'],
            ['track', 'exam_section', 'position', 'content'],
        );

        return Response::structured(['id' => $row['id'], 'saved' => true]);
    }
}
