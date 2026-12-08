<?php

namespace App\Accounts;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Passport\Passport;

class UserAdministration
{
    use PasswordValidationRules, ProfileValidationRules;

    public const ROLES = ['member', 'trainer', 'admin'];

    public static function role(User $user): string
    {
        return match (true) {
            $user->is_admin === true => 'admin',
            $user->is_trainer === true => 'trainer',
            default => 'member',
        };
    }

    /** @return Builder<User> */
    public function query(?string $search): Builder
    {
        return User::query()->when($search, fn (Builder $query) => $query->where(fn (Builder $filter) =>
            $filter->whereLike('name', '%'.$search.'%')->orWhereLike('email', '%'.$search.'%')))
            ->orderBy('name')->orderBy('id');
    }

    /** @param array<string, mixed> $input */
    public function create(array $input, ?string $password = null): User
    {
        $data = $this->validateAccount($input);
        if ($password !== null) {
            Validator::validate(['password' => $password, 'password_confirmation' => $password], [
                'password' => $this->passwordRules(),
            ]);
        }

        $user = new User;
        $user->forceFill([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $password ?? Str::password(48),
            'email_verified_at' => $data['verified'] ? now() : null,
            'is_admin' => $data['role'] === 'admin',
            'is_trainer' => $data['role'] === 'trainer',
        ])->save();

        return $user;
    }

    /** @param array<string, mixed> $input */
    public function update(User $user, array $input): User
    {
        return DB::transaction(function () use ($user, $input): User {
            $admins = User::query()->where('is_admin', true)->orderBy('id')->lockForUpdate()
                ->get(['id', 'email_verified_at']);
            $current = User::query()->lockForUpdate()->findOrFail($user->id);
            $data = $this->validateAccount([
                'name' => $current->name,
                'email' => $current->email,
                'role' => self::role($current),
                'verified' => $current->hasVerifiedEmail(),
                ...$input,
            ], $current);
            $newAdmin = $data['role'] === 'admin';
            $verified = (bool) $data['verified']
                && ($current->email === $data['email'] || ($input['verified'] ?? false));
            $others = $admins->where('id', '!=', $current->id);

            if ($current->is_admin && ((! $newAdmin && $others->isEmpty())
                || ($current->hasVerifiedEmail() && (! $newAdmin || ! $verified) && $others->whereNotNull('email_verified_at')->isEmpty()))) {
                throw ValidationException::withMessages([
                    'role' => 'Das letzte nutzbare Administratorkonto muss erhalten bleiben.',
                ]);
            }

            $emailChanged = $current->email !== $data['email'];
            if ($emailChanged) {
                Password::broker()->deleteToken($current);
            }

            $current->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'is_admin' => $newAdmin,
                'is_trainer' => $data['role'] === 'trainer',
                'email_verified_at' => $verified
                    ? ($current->email === $data['email'] ? ($current->email_verified_at ?? now()) : now())
                    : null,
            ])->save();

            if ($emailChanged) {
                Password::broker()->deleteToken($current);
            }

            return $current;
        }, 3);
    }

    /** @param array<string, mixed> $input */
    public function setTemporaryPassword(User $user, array $input): void
    {
        $data = Validator::validate($input, ['password' => $this->passwordRules()]);

        DB::transaction(function () use ($user, $data): void {
            $current = User::query()->lockForUpdate()->findOrFail($user->id);
            if (Hash::check($data['password'], $current->password)) {
                throw ValidationException::withMessages(['password' => 'Wähle ein anderes temporäres Passwort.']);
            }

            $current->forceFill([
                'password' => $data['password'],
                'must_change_password' => true,
                'remember_token' => Str::random(60),
            ])->save();
            Password::broker()->deleteToken($current);

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $current->id)->delete();
            }

            $tokens = $current->tokens();
            Passport::refreshToken()->newQuery()->whereIn('access_token_id', (clone $tokens)->select('id'))
                ->update(['revoked' => true]);
            $tokens->update(['revoked' => true]);
            Passport::authCode()->newQuery()->where('user_id', $current->id)->update(['revoked' => true]);
        }, 3);
    }

    public function sendPasswordLink(User $user): string
    {
        return Password::sendResetLink(['email' => $user->email]);
    }

    /** @param array<string, mixed> $input */
    private function validateAccount(array $input, ?User $user = null): array
    {
        if (is_string($input['email'] ?? null)) {
            $input['email'] = Str::lower(trim($input['email']));
        }

        return Validator::validate($input, [
            ...$this->profileRules($user?->id),
            'role' => ['required', Rule::in(self::ROLES)],
            'verified' => ['required', 'boolean'],
        ]);
    }
}
