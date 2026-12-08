<?php

namespace App\Http\Controllers;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RequiredPasswordChangeController extends Controller
{
    use PasswordValidationRules;

    public function show(Request $request): Response|RedirectResponse
    {
        return $request->user()->must_change_password
            ? Inertia::render('auth/ChangeRequiredPassword')
            : to_route('dashboard');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => [...$this->passwordRules(), 'different:current_password'],
        ]);
        $changed = DB::transaction(function () use ($request, $data): bool {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            if (! $user->must_change_password) {
                return false;
            }
            if (! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'Das temporäre Passwort stimmt nicht.']);
            }

            $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
            Password::broker()->deleteToken($user);

            return true;
        });

        if ($changed) {
            $request->user()->refresh();
            $request->session()->regenerate(true);
        }

        return redirect()->intended(route('dashboard'));
    }
}
