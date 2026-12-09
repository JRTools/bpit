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

    public function test_subtasks_keep_their_order_and_exercise_access_rules(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $learner = User::factory()->create(['specialization' => 'software']);
        $published = LearningExercise::query()->forceCreate([
            'id' => 'practice', 'position' => 80, 'exam_section' => 10, 'track' => 'software',
            'published' => true, 'content' => ['title' => 'Übung', 'prompt' => 'Erkläre die Entscheidung.'],
        ]);
        $draft = LearningExercise::query()->forceCreate([
            'id' => 'draft', 'position' => 81, 'exam_section' => 10, 'track' => 'software',
            'published' => false, 'content' => ['title' => 'Entwurf', 'prompt' => 'Entwurf.'],
        ]);
        $task = (string) Str::uuid();
        $child = (string) Str::uuid();
        $hidden = (string) Str::uuid();
        $input = [
            'title' => 'Prüfungstraining', 'track' => null, 'published' => true,
            'sections' => [['title' => 'Klausur', 'steps' => [
                ['key' => $task, 'title' => 'Aufgabe', 'children' => [
                    ['key' => $hidden, 'title' => 'Entwurf', 'exercise_id' => $draft->id],
                    ['key' => $child, 'title' => 'Vorbereitung', 'exercise_id' => $published->id],
                ]],
            ]]],
        ];

        $this->actingAs($admin)->post('/admin/study-paths', $input)->assertSessionHasNoErrors()->assertRedirect();
        $path = StudyPath::query()->sole();
        $url = '/learn/path/'.$path->id;

        $duplicate = $input;
        $duplicate['sections'][0]['steps'][0]['children'][0]['key'] = $task;
        $this->put('/admin/study-paths/'.$path->id, $duplicate)->assertSessionHasErrors('sections');

        $this->actingAs($learner)->get("$url/$task")->assertInertia(fn ($page) => $page
            ->where('next', $child)->has('sections.0.steps.0.children', 1)
            ->where('sections.0.steps.0.children.0.key', $child));
        $this->get("$url/$child")->assertInertia(fn ($page) => $page
            ->where('previous', $task)->where('exercise.title', 'Übung'));
        $this->put("$url/$child/answers/practice", ['answer' => 'Begründung'])->assertRedirect("$url/$child");
        $this->get("$url/$hidden")->assertNotFound();
        $this->put("$url/$hidden/answers/draft", ['answer' => 'Gesperrt'])->assertNotFound();
    }
}
