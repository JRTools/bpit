<?php

namespace Tests\Feature;

use App\Models\LearningExercise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CurriculumTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_learner_can_structure_a_private_curriculum_and_resume_a_linked_exercise(): void
    {
        $learner = User::factory()->create();
        $this->actingAs($learner)->post('/curricula', ['title' => 'Persönlicher Lehrplan'])->assertRedirect();
        $id = DB::table('curricula')->value('id');
        $url = '/curricula/'.$id;

        $this->post($url.'/items', ['title' => 'Prüfungsteil'])->assertRedirect($url);
        $parent = DB::table('curriculum_items')->value('id');
        $this->post($url.'/items', ['title' => 'Prüfungsbereich', 'parent_id' => $parent])->assertRedirect($url);
        $child = DB::table('curriculum_items')->where('parent_id', $parent)->value('id');
        $this->post($url.'/objectives', ['objective' => 'Eine Entscheidung begründen', 'item_id' => $child])->assertRedirect($url);
        $objective = DB::table('curriculum_objectives')->value('id');

        $this->get($url)->assertInertia(fn ($page) => $page
            ->where('plan.items.1.objective_ids.0', $objective)
            ->where('plan.objectives.0.has_published_content', false));

        $this->exercise('linked-test', true);
        $this->exercise('draft-test', false);
        $link = ['objective_id' => $objective, 'target' => 'exercise', 'linked' => true];
        $this->patch($url.'/links', [...$link, 'exercise_id' => 'draft-test'])->assertNotFound();
        $this->patch($url.'/links', [...$link, 'exercise_id' => 'linked-test'])->assertRedirect($url);
        $this->get($url)->assertInertia(fn ($page) => $page
            ->where('plan.objectives.0.has_published_content', true)
            ->where('plan.objectives.0.exercises.0.id', 'linked-test'));

        $this->put($url.'/exercises/linked-test', ['answer' => 'Meine Begründung'])->assertRedirect();
        $this->get($url.'/exercises/linked-test')->assertInertia(fn ($page) => $page
            ->where('answer', 'Meine Begründung'));

        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->get($url.'/exercises/linked-test')->assertNotFound();
    }

    public function test_shared_plans_hide_drafts_and_require_admin_rights_to_edit(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $student = User::factory()->create();
        $this->actingAs($admin)->post('/curricula', ['title' => 'Gemeinsamer Lehrplan', 'shared' => true])->assertRedirect();
        $id = DB::table('curricula')->value('id');
        $url = '/curricula/'.$id;
        $this->post($url.'/objectives', ['objective' => 'Testlernziel'])->assertRedirect($url);
        $objective = DB::table('curriculum_objectives')->value('id');
        $this->exercise('unpublished-test', false);
        $this->patch($url.'/links', [
            'objective_id' => $objective, 'target' => 'exercise', 'exercise_id' => 'unpublished-test', 'linked' => true,
        ])->assertRedirect($url);

        $this->actingAs($student)->get($url)->assertInertia(fn ($page) => $page
            ->where('plan.editable', false)
            ->where('plan.objectives.0.exercises', []));
        $this->get($url.'/exercises/unpublished-test')->assertNotFound();
        $this->post($url.'/items', ['title' => 'Fremder Punkt'])->assertForbidden();
        $this->post('/curricula', ['title' => 'Nicht autorisiert', 'shared' => true])->assertForbidden();
    }

    private function exercise(string $id, bool $published): void
    {
        $exercise = new LearningExercise;
        $exercise->id = $id;
        $exercise->position = 1;
        $exercise->published = $published;
        $exercise->content = ['title' => 'Test', 'prompt' => 'Testaufgabe'];
        $exercise->save();
    }
}
