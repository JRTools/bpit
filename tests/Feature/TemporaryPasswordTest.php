<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TemporaryPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sets_an_initial_password_that_must_be_changed_before_using_bpit(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create(['password' => 'OldTestPassword!']);
        $temporary = 'TemporaryPass!123';
        $permanent = 'PermanentPass!123';
        $settings = '/admin/users/'.$user->id.'/temporary-password';

        $this->actingAs($user)->put($settings, ['password' => $temporary, 'password_confirmation' => $temporary])
            ->assertForbidden();
        $this->actingAs($admin)->put($settings, ['password' => $temporary, 'password_confirmation' => $temporary])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.users.edit', $user));
        $this->assertTrue($user->refresh()->must_change_password);
        $this->assertTrue(Hash::check($temporary, $user->password));

        $this->post('/logout')->assertRedirect();
        $this->post('/login', ['email' => $user->email, 'password' => 'OldTestPassword!'])
            ->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => $temporary])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertRedirect(route('password.change-required.show'));
        $this->get(route('password.change-required.show'))->assertInertia(fn ($page) => $page->component('auth/ChangeRequiredPassword'));

        $this->put(route('password.change-required.update'), [
            'current_password' => $temporary, 'password' => $temporary, 'password_confirmation' => $temporary,
        ])->assertSessionHasErrors('password');
        $this->assertTrue($user->refresh()->must_change_password);

        $this->put(route('password.change-required.update'), [
            'current_password' => $temporary, 'password' => $permanent, 'password_confirmation' => $permanent,
        ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));
        $this->assertFalse($user->refresh()->must_change_password);
        $this->assertTrue(Hash::check($permanent, $user->password));
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_console_sets_temporary_password_without_a_plaintext_argument(): void
    {
        $user = User::factory()->create();

        $this->artisan('bpit:user:temporary-password', ['email' => $user->email])
            ->expectsQuestion('Temporäres Passwort', 'TemporaryPass!123')
            ->expectsQuestion('Temporäres Passwort wiederholen', 'TemporaryPass!123')
            ->assertSuccessful();

        $this->assertTrue($user->refresh()->must_change_password);
        $this->assertTrue(Hash::check('TemporaryPass!123', $user->password));
    }
}
