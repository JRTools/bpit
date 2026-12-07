<?php

namespace Tests\Feature;

use App\Models\LearningExercise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_switching_tracks_preserves_drafts_and_keeps_them_private(): void
    {
        LearningExercise::upsert([[
            'id' => 'migration-requirements-v1',
            'track' => 'infrastructure',
            'position' => 1,
            'exam_section' => 8,
            'published' => true,
            'content' => json_encode(['title' => 'Test', 'prompt' => 'Test'], JSON_THROW_ON_ERROR),
        ]], ['id'], ['content']);

        $learner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($learner)->patch('/learning/track', ['track' => 'infrastructure'])
            ->assertRedirect(route('dashboard'));
        $this->put('/learning/answers/migration-requirements-v1', ['answer' => 'Ausfallzeit klären.'])
            ->assertRedirect(route('dashboard'));
        $this->patch('/learning/track', ['track' => 'security'])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->where('examParts.0.areas.0.section', 9)
            ->where('examParts.1.areas.0.section', 13)
            ->where('examParts.2.areas.0.section', 16)
            ->where('examParts.3.areas.0.section', 18)
            ->missing('exercises.migration-requirements-v1'));
        $this->put('/learning/answers/migration-requirements-v1', ['answer' => 'Überschreiben'])
            ->assertNotFound();
        $this->patch('/learning/track', ['track' => 'infrastructure'])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->where('answers.migration-requirements-v1', 'Ausfallzeit klären.')
            ->where('examParts.0.areas.0.section', 8)
            ->where('examParts.1.areas.0.section', 13)
            ->where('examParts.2.areas.0.section', 16)
            ->where('examParts.3.areas.0.section', 18));

        $this->actingAs($other)->patch('/learning/track', ['track' => 'infrastructure']);
        $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->missing('answers.migration-requirements-v1'));
    }
}
