<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_and_updates_accounts_and_can_request_a_password_link(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs(User::factory()->create())->get('/admin/users')->assertForbidden();
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Neue Person', 'email' => 'TRAINER@example.org', 'role' => 'trainer', 'verified' => false,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $user = User::where('email', 'trainer@example.org')->sole();
        $this->assertTrue($user->is_trainer);
        $this->get('/admin/users?q=trainer')->assertInertia(fn ($page) => $page
            ->where('users.data.0.role', 'trainer')->missing('users.data.0.password'));

        $this->patch('/admin/users/'.$user->id, ['role' => 'member'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertFalse($user->refresh()->is_trainer);

        $this->post('/admin/users/'.$user->id.'/password-link')->assertSessionHasNoErrors()->assertRedirect();
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_last_verified_admin_is_protected_in_browser_and_console(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        User::factory()->unverified()->create(['is_admin' => true]);

        $this->actingAs($admin)->patch('/admin/users/'.$admin->id, ['role' => 'member'])
            ->assertSessionHasErrors('role');
        $this->artisan('bpit:admin', ['email' => $admin->email, '--revoke' => true])->assertExitCode(1);

        $this->artisan('bpit:user:update', ['account' => $admin->email, '--name' => 'Neuer Name'])
            ->assertSuccessful();
        $this->assertSame('Neuer Name', $admin->refresh()->name);
        $this->assertTrue($admin->is_admin);
    }

    public function test_console_can_create_and_list_a_trainer(): void
    {
        $this->artisan('bpit:user:create', ['email' => 'trainer@example.org', '--name' => 'Trainerkonto', '--role' => 'trainer'])
            ->expectsQuestion('Passwort', 'mY!TestPassword3')
            ->expectsQuestion('Passwort wiederholen', 'mY!TestPassword3')
            ->assertSuccessful();

        $this->artisan('bpit:user:list', ['--search' => 'Trainerkonto'])->expectsOutputToContain('trainer@example.org')
            ->assertSuccessful();
    }
}
