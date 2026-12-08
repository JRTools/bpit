<?php

namespace Tests\Feature;

use App\Models\LearningExercise;
use App\Models\StudyPath;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StudyPathTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_study_path_orders_existing_content_and_transfer_without_curriculum_links(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $learner = User::factory()->create(['specialization' => 'infrastructure']);
        $otherTrack = User::factory()->create(['specialization' => 'analytics']);
        $exercise = LearningExercise::query()->forceCreate([
            'id' => 'migration', 'position' => 80, 'exam_section' => 8, 'track' => 'infrastructure',
            'published' => true, 'content' => ['title' => 'Migration', 'prompt' => 'Wähle ein Verfahren.'],
        ]);
        $bridge = (string) Str::uuid();
        $task = (string) Str::uuid();
        $input = [
            'title' => 'Vom Bedarf zur Entscheidung', 'track' => 'infrastructure', 'published' => false,
            'sections' => [['title' => 'Grundlagen', 'steps' => [
                ['key' => $bridge, 'title' => 'Vorwissen aktivieren', 'intro' => '<p onclick="void(0)">Erinnere dich an die Anforderungen.</p>'],
                ['key' => $task, 'title' => 'Verfahren anwenden', 'exercise_id' => $exercise->id, 'transfer' => '<p>Übertrage die Entscheidung auf ein zweites Lager.</p>'],
            ]]],
        ];

        $this->actingAs($admin)->get('/admin/study-paths/create')->assertInertia(fn ($page) => $page
            ->component('admin/StudyPathEditor')->where('path', null));
        $this->post('/admin/study-paths', $input)->assertSessionHasNoErrors()->assertRedirect();
        $path = StudyPath::query()->sole();
        $url = '/learn/path/'.$path->id;

        $this->actingAs($learner)->get($url)->assertNotFound();
        $this->get('/admin/study-paths')->assertForbidden();
        $this->actingAs($admin)->put('/admin/study-paths/'.$path->id, [...$input, 'published' => true])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->actingAs($otherTrack)->get($url)->assertNotFound();
        $this->actingAs($learner)->get('/learn')->assertInertia(fn ($page) => $page
            ->component('study/Index')->where('paths.0.id', $path->id));
        $this->get($url)->assertInertia(fn ($page) => $page
            ->component('study/Show')->where('step.key', $bridge)->where('next', $task)
            ->where('step.intro', '<p>Erinnere dich an die Anforderungen.</p>'));
        $this->get("$url/$task")->assertInertia(fn ($page) => $page->where('previous', $bridge)
            ->where('exercise.title', 'Migration')->where('step.transfer', '<p>Übertrage die Entscheidung auf ein zweites Lager.</p>'));
        $this->put("$url/$bridge/answers/migration", ['answer' => 'Falsch platziert'])->assertNotFound();
        $this->put("$url/$task/answers/migration", ['answer' => 'Delta verwenden'])->assertRedirect("$url/$task");
        $this->get("$url/$task")->assertInertia(fn ($page) => $page->where('answer', 'Delta verwenden'));

        $exercise->forceFill(['published' => false])->save();
        $this->get("$url/$task")->assertNotFound();
        $this->put("$url/$task/answers/migration", ['answer' => 'Gesperrt'])->assertNotFound();
    }
}
