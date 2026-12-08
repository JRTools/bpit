<?php

namespace App\Accounts;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
