<?php

namespace Tests\Feature;

use App\Models\LearningExercise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class LearningContentAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_open_review_and_change_publication(): void
    {
        $exercise = $this->exercise();
        $review = route('admin.learning-content.show', $exercise);
        $publication = route('admin.learning-content.publication', $exercise);

        $this->get($review)->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.learning-content.index'))->assertForbidden();
        $this->get($review)->assertForbidden();
        $this->patch($publication, ['published' => true])->assertForbidden();
        $this->assertFalse($exercise->refresh()->published);
    }

    public function test_admin_can_review_publish_and_hide_an_exercise(): void
    {
        $exercise = $this->exercise();
        $index = route('admin.learning-content.index');
        $review = route('admin.learning-content.show', $exercise);
        $publication = route('admin.learning-content.publication', $exercise);
        $revision = '';

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get($index)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('canManageLearningContent', true)
            ->where('exercises.data.0.published', false));

        $this->get($review)->assertInertia(function (AssertableInertia $page) use (&$revision): void {
            $page->where('exercise.solution', 'Testlösung');
            $revision = $page->toArray()['props']['revision'];
        });
        $this->patch($publication, ['published' => true, 'revision' => $revision, 'exam_section' => 13])->assertRedirect($review);
        $this->assertTrue($exercise->refresh()->published);

        $learner = User::factory()->create();
        $admin = auth()->user();
        $this->actingAs($learner)->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('exercises.review-test.title', 'Test'));

        $this->actingAs($admin)->get($review)->assertInertia(function (AssertableInertia $page) use (&$revision): void {
            $revision = $page->toArray()['props']['revision'];
        });
        $this->patch($publication, ['published' => false, 'revision' => $revision])->assertRedirect($review);
        $this->assertFalse($exercise->refresh()->published);

        $this->actingAs($learner)->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page->missing('exercises.review-test'));
    }

    public function test_changed_content_requires_a_new_review_before_publication(): void
    {
        $exercise = $this->exercise();
        $review = route('admin.learning-content.show', $exercise);
        $revision = '';

        $this->actingAs(User::factory()->create(['is_admin' => true]))->get($review)
            ->assertInertia(function (AssertableInertia $page) use (&$revision): void {
                $revision = $page->toArray()['props']['revision'];
            });

        $exercise->content = [...$exercise->content, 'prompt' => 'Neue Aufgabe'];
        $exercise->save();

        $this->from($review)->patch(route('admin.learning-content.publication', $exercise), [
            'published' => true,
            'revision' => $revision,
        ])->assertRedirect($review)->assertSessionHasErrors('revision');
        $this->assertFalse($exercise->refresh()->published);
    }

    private function exercise(): LearningExercise
    {
        $exercise = new LearningExercise;
        $exercise->id = 'review-test';
        $exercise->position = 1;
        $exercise->published = false;
        $exercise->content = ['title' => 'Test', 'prompt' => 'Testaufgabe', 'solution' => 'Testlösung'];
        $exercise->save();

        return $exercise;
    }
}
