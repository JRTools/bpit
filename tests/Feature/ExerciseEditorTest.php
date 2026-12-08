<?php

namespace Tests\Feature;

use App\Learning\CurriculumStore;
use App\Models\LearningExercise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExerciseEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_a_structured_draft_and_learners_can_resume_it_through_two_goals(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $student = User::factory()->create();
        $plans = app(CurriculumStore::class);
        $plan = $plans->savePlan($admin, ['title' => 'Gemeinsamer Lehrplan', 'shared' => true]);
        $item = $plans->saveItem($admin, $plan, ['title' => 'Prüfungsbereich']);
        $first = $plans->saveObjective($admin, $plan, ['objective' => 'Optionen vergleichen', 'item_id' => $item]);
        $second = $plans->saveObjective($admin, $plan, ['objective' => 'Entscheidung begründen', 'item_id' => $item]);

        $this->actingAs($student)->get('/admin/learning-content/create')->assertForbidden();
        $this->actingAs($admin)->get('/admin/learning-content/objectives/search?q=Optionen')
            ->assertOk()->assertJsonPath('0.id', $first);
        $this->post('/admin/learning-content', [
            'track' => null,
            'exam_section' => 13,
            'position' => 1,
            'content' => ['title' => 'Fallentscheidung', 'prompt' => 'Begründe deine Wahl.',
                'prompt_html' => '<p onclick="void(0)"><strong>Begründe</strong> deine Wahl.</p>',
                'hint' => 'Achte auf die Reihenfolge.',
                'criteria' => ['Abhängigkeiten benennen', 'Zeitbedarf begründen'],
                'formatted' => [
                    'hint' => '<p onclick="void(0)">Achte auf die <em>Reihenfolge</em>.</p>',
                    'criteria' => [null, '<p><strong>Zeitbedarf</strong> begründen</p>'],
                ],
                'blocks' => [
                    ['type' => 'comparison', 'title' => 'Optionen', 'text' => "Option|Kosten\nA|10"],
                    ['type' => 'explanation', 'title' => 'Erläuterung', 'text' => 'Kriterien', 'html' => '<ul><li>Kriterien</li></ul>'],
                    ['type' => 'diagram', 'title' => 'Vorgänger', 'text' => "flowchart TD\nA --> B", 'html' => '<p>Aufgabe B folgt auf A.</p>'],
                ]],
            'links' => [
                ['id' => $first, 'learning_role' => 'practice', 'learning_position' => 2],
                ['id' => $second, 'learning_role' => 'assess', 'learning_position' => 1],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $exercise = LearningExercise::query()->sole();
        $this->assertFalse($exercise->published);
        $this->assertDatabaseCount('curriculum_objective_exercise', 2);
        $this->assertDatabaseHas('curriculum_objective_exercise', [
            'exercise_id' => $exercise->id, 'objective_id' => $second, 'learning_role' => 'assess',
        ]);

        $address = fn (int $goal): string => '/learn?'.http_build_query([
            'plan' => $plan, 'goal' => $goal, 'exercise' => $exercise->id,
        ]);
        $this->actingAs($student)->get($address($first))->assertNotFound();
        $exercise->published = true;
        $exercise->save();

        $this->get($address($first))->assertInertia(fn ($page) => $page
            ->where('exercise.prompt_html', '<p><strong>Begründe</strong> deine Wahl.</p>')
            ->where('exercise.hint', 'Achte auf die Reihenfolge.')
            ->where('exercise.formatted.hint', '<p>Achte auf die <em>Reihenfolge</em>.</p>')
            ->where('exercise.formatted.criteria', [null, '<p><strong>Zeitbedarf</strong> begründen</p>'])
            ->where('exercise.blocks.0.type', 'comparison')
            ->where('exercise.blocks.1.html', '<ul><li>Kriterien</li></ul>')
            ->where('exercise.blocks.2.text', "flowchart TD\nA --> B")
            ->where('exercise.blocks.2.html', '<p>Aufgabe B folgt auf A.</p>')
            ->where('goal.exercises.0.learning_role', 'practice'));
        $this->put("/learn/answers/{$plan}/{$exercise->id}?goal={$first}", ['answer' => 'Meine Wahl'])
            ->assertRedirect();
        $this->get($address($second))->assertInertia(fn ($page) => $page
            ->where('goal.exercises.0.learning_role', 'assess')
            ->where('answer', 'Meine Wahl'));
        $this->assertSame(1, DB::table('learning_answers')->count());
    }

    public function test_diagram_rejects_configuration_directives(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]))->post('/admin/learning-content', [
            'track' => null, 'exam_section' => 13, 'position' => 0, 'links' => [],
            'content' => [
                'title' => 'Abläufe planen', 'prompt' => 'Erkläre die Reihenfolge.',
                'blocks' => [['type' => 'diagram', 'title' => 'Ablauf', 'text' => "flowchart TD\n%%{init: {}}%%\nA --> B"]],
            ],
        ])->assertSessionHasErrors('content.blocks.0.text');
        $this->assertDatabaseCount('learning_exercises', 0);
    }
}
