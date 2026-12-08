<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class ContentMcpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($key, $privateKey);
        config([
            'passport.private_key' => $privateKey,
            'passport.public_key' => openssl_pkey_get_details($key)['key'],
        ]);
    }

    public function test_content_tools_require_an_oauth_admin(): void
    {
        $endpoint = '/mcp/learning-content';
        $message = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'];
        $headers = ['Accept' => 'application/json, text/event-stream'];
        $admin = User::factory()->create(['is_admin' => true]);
        $learner = User::factory()->create();

        $this->actingAs($admin, 'web')->postJson($endpoint, $message, $headers)
            ->assertUnauthorized();

        $bearer = [...$headers, 'Authorization' => 'Bearer test-token'];
        Passport::actingAs($learner, ['mcp:use']);
        $this->postJson($endpoint, $message, $bearer)->assertForbidden();

        Passport::actingAs($admin, []);
        $this->postJson($endpoint, $message, $bearer)->assertForbidden();

        Passport::actingAs($admin, ['mcp:use']);
        $this->postJson($endpoint, $message, $bearer)
            ->assertOk()
            ->assertJsonPath('result.tools.0.name', 'list_learning_exercises');
    }

    public function test_admin_can_authorize_a_client_with_pkce_and_use_the_issued_token(): void
    {
        config(['mcp.redirect_domains' => ['https://client.example']]);

        $redirect = 'https://client.example/callback';
        $client = $this->postJson('/oauth/register', [
            'client_name' => 'Test',
            'redirect_uris' => [$redirect],
        ])->assertCreated()->json('client_id');

        $verifier = str_repeat('a', 64);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $authorize = '/oauth/authorize?'.http_build_query([
            'client_id' => $client,
            'redirect_uri' => $redirect,
            'response_type' => 'code',
            'scope' => 'mcp:use',
            'state' => 'test-state',
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ]);

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin, 'web')->get($authorize)->assertOk();
        $approval = $this->post('/oauth/authorize', [
            'auth_token' => session('authToken'),
            'client_id' => $client,
            'state' => 'test-state',
        ])->assertRedirect();

        parse_str(parse_url($approval->headers->get('Location'), PHP_URL_QUERY), $parameters);
        $token = $this->post('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $client,
            'redirect_uri' => $redirect,
            'code_verifier' => $verifier,
            'code' => $parameters['code'],
        ], ['Accept' => 'application/json'])->assertOk()->json('access_token');

        $headers = ['Accept' => 'application/json, text/event-stream', 'Authorization' => 'Bearer '.$token];
        $message = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'];
        $this->postJson('/mcp/learning-content', $message, $headers)
            ->assertOk()->assertJsonPath('result.tools.0.name', 'list_learning_exercises');

        $admin->forceFill(['is_admin' => false])->save();
        auth()->forgetGuards();
        $this->postJson('/mcp/learning-content', $message, $headers)->assertForbidden();
    }

    public function test_admin_can_build_and_inspect_curriculum_links_over_mcp(): void
    {
        Passport::actingAs(User::factory()->create(['is_admin' => true]), ['mcp:use']);
        $call = fn (string $name, array $arguments) => $this->postJson('/mcp/learning-content', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => ['name' => $name, 'arguments' => $arguments],
        ], ['Accept' => 'application/json, text/event-stream', 'Authorization' => 'Bearer test-token'])->assertOk();

        $plan = $call('manage_curriculum', ['action' => 'save_plan', 'title' => 'Testplan'])
            ->json('result.structuredContent.curriculum_id');
        $item = $call('manage_curriculum', ['action' => 'save_item', 'curriculum_id' => $plan, 'title' => 'Testpunkt'])
            ->json('result.structuredContent.item_id');
        $objective = $call('manage_curriculum', [
            'action' => 'save_objective', 'curriculum_id' => $plan, 'item_id' => $item, 'objective' => 'Testlernziel',
        ])->json('result.structuredContent.objective_id');

        $call('read_curriculum', ['curriculum_id' => $plan, 'item_id' => $item])
            ->assertJsonPath('result.structuredContent.objectives.0.id', $objective);
        $call('read_curriculum', ['curriculum_id' => $plan, 'objective_id' => $objective])
            ->assertJsonPath('result.structuredContent.has_published_content', false);

        $call('save_learning_exercise', [
            'id' => 'curriculum-linked-test', 'track' => 'infrastructure', 'position' => 1,
            'content' => ['title' => 'Testinhalt', 'prompt' => 'Testaufgabe'],
        ])->assertJsonPath('result.structuredContent.saved', true);
        $call('manage_curriculum', [
            'action' => 'set_link', 'curriculum_id' => $plan, 'objective_id' => $objective,
            'target' => 'exercise', 'exercise_id' => 'curriculum-linked-test', 'linked' => true,
        ])->assertJsonPath('result.structuredContent.updated', true);
        $call('read_curriculum', ['curriculum_id' => $plan, 'objective_id' => $objective])
            ->assertJsonPath('result.structuredContent.exercises.0.id', 'curriculum-linked-test')
            ->assertJsonPath('result.structuredContent.has_published_content', false);
    }

    public function test_mcp_imports_details_idempotently_and_reports_published_coverage(): void
    {
        Passport::actingAs(User::factory()->create(['is_admin' => true]), ['mcp:use']);
        $call = fn (string $name, array $arguments) => $this->postJson('/mcp/learning-content', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => ['name' => $name, 'arguments' => $arguments],
        ], ['Accept' => 'application/json, text/event-stream', 'Authorization' => 'Bearer test-token'])->assertOk();

        $plan = $call('manage_curriculum', ['action' => 'save_plan', 'title' => 'Testplan'])
            ->json('result.structuredContent.curriculum_id');
        $create = ['action' => 'save_objective', 'curriculum_id' => $plan];
        $parent = $call('manage_curriculum', [...$create, 'objective' => 'Anforderung'])
            ->json('result.structuredContent.objective_id');
        $details = [
            ...$create, 'parent_objective_id' => $parent, 'objective' => 'Detail',
            'source' => 'Testausgabe', 'source_reference' => '1.1.1', 'competency_level' => 'anwenden',
        ];
        $child = $call('manage_curriculum', $details)->json('result.structuredContent.objective_id');
        $call('manage_curriculum', $details)->assertJsonPath('result.structuredContent.objective_id', $child);

        $call('save_learning_exercise', [
            'id' => 'objective-detail-test', 'track' => 'infrastructure', 'position' => 1,
            'content' => ['title' => 'Test', 'prompt' => 'Test'],
        ])->assertJsonPath('result.structuredContent.saved', true);
        $call('manage_curriculum', [
            'action' => 'set_link', 'curriculum_id' => $plan, 'objective_id' => $child,
            'target' => 'exercise', 'exercise_id' => 'objective-detail-test', 'linked' => true,
        ]);
        $inspect = ['curriculum_id' => $plan, 'objective_id' => $parent];
        $call('read_curriculum', $inspect)
            ->assertJsonPath('result.structuredContent.detail_count', 1)
            ->assertJsonPath('result.structuredContent.linked_detail_count', 1)
            ->assertJsonPath('result.structuredContent.published_detail_count', 0)
            ->assertJsonPath('result.structuredContent.details.0.competency_level', 'anwenden');

        $call('set_exercise_publication', ['id' => 'objective-detail-test', 'published' => true]);
        $call('read_curriculum', $inspect)
            ->assertJsonPath('result.structuredContent.published_detail_count', 1);
    }

    public function test_admin_can_save_and_publish_content_for_learners(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Passport::actingAs($admin, ['mcp:use']);

        $endpoint = '/mcp/learning-content';
        $headers = ['Accept' => 'application/json, text/event-stream', 'Authorization' => 'Bearer test-token'];
        $call = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call'];
        $this->postJson($endpoint, [...$call, 'params' => [
            'name' => 'save_learning_exercise',
            'arguments' => [
                'id' => 'test-unit',
                'track' => 'common',
                'exam_section' => 13,
                'position' => 1,
                'content' => ['title' => 'Test', 'prompt' => 'Test'],
            ],
        ]], $headers)->assertOk()->assertJsonPath('result.structuredContent.saved', true);

        $learner = User::factory()->create();
        $this->actingAs($learner, 'web')->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->missing('exercises.test-unit'));

        $this->postJson($endpoint, [...$call, 'params' => [
            'name' => 'set_exercise_publication',
            'arguments' => ['id' => 'test-unit', 'published' => true],
        ]], $headers)->assertOk()->assertJsonPath('result.structuredContent.published', true);

        $this->actingAs($learner, 'web')->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('exercises.test-unit.title', 'Test'));
    }

    public function test_admin_can_manage_study_paths_and_site_content_over_mcp(): void
    {
        $endpoint = '/mcp/learning-content';
        Passport::actingAs(User::factory()->create(['is_admin' => true]), ['mcp:use']);
        $headers = ['Accept' => 'application/json, text/event-stream', 'Authorization' => 'Bearer test-token'];
        $tools = $this->postJson($endpoint, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], $headers)
            ->assertOk()->json('result.tools');
        $this->assertContains('manage_study_path', array_column($tools, 'name'));
        $this->assertContains('manage_site_page', array_column($tools, 'name'));

        $call = fn (string $name, array $arguments) => $this->postJson($endpoint, [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
            'params' => ['name' => $name, 'arguments' => $arguments],
        ], $headers)->assertOk();

        $path = $call('manage_study_path', [
            'action' => 'save', 'title' => 'Transferpfad', 'track' => null, 'published' => false,
            'sections' => [['title' => 'Transfer', 'steps' => [[
                'key' => '123e4567-e89b-42d3-a456-426614174000', 'title' => 'Übertragen',
                'transfer' => '<p>Begründe die Entscheidung.</p>',
            ]]]],
        ])->assertJsonPath('result.structuredContent.published', false)->json('result.structuredContent.id');

        $call('manage_study_path', ['action' => 'set_publication', 'id' => $path, 'published' => true])
            ->assertJsonPath('result.structuredContent.published', true);
        $call('manage_study_path', ['action' => 'read', 'id' => $path])
            ->assertJsonPath('result.structuredContent.sections.0.steps.0.transfer', '<p>Begründe die Entscheidung.</p>');
        $call('manage_study_path', ['action' => 'read', 'id' => 999])
            ->assertJsonPath('result.isError', true);

        $defaults = ['action' => 'save', 'kind' => 'page', 'visibility' => 2, 'menu_position' => 10, 'entries' => [], 'published' => false];
        $page = $call('manage_site_page', [...$defaults, 'title' => 'Trainermaterial', 'slug' => 'trainermaterial',
            'body_html' => '<p onclick="void(0)">Material</p>',
        ])->assertJsonPath('result.structuredContent.body_html', '<p>Material</p>')->json('result.structuredContent.id');

        $collection = $call('manage_site_page', [...$defaults, 'title' => 'Übersicht', 'slug' => 'startseite',
            'kind' => 'collection', 'visibility' => 0, 'entries' => [$page], 'menu_label' => 'Übersicht',
        ])->assertJsonPath('result.structuredContent.entries.0', $page)->json('result.structuredContent.id');
        $call('manage_site_page', ['action' => 'set_publication', 'id' => $collection, 'published' => true])
            ->assertJsonPath('result.structuredContent.published', true)
            ->assertJsonPath('result.structuredContent.menu_label', 'Übersicht')
            ->assertJsonPath('result.structuredContent.entries.0', $page);
        $call('manage_site_page', ['action' => 'read', 'id' => $page])
            ->assertJsonPath('result.structuredContent.visibility', 2);
    }
}
