<?php

namespace App\Http\Controllers\Admin;

use App\Accounts\UserAdministration;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UsersController extends Controller
{
    public function __construct(private UserAdministration $accounts) {}

    public function index(Request $request): Response
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);

        return Inertia::render('admin/Users', [
            'search' => $data['q'] ?? '',
            'users' => $this->accounts->query($data['q'] ?? null)
                ->paginate(30, ['id', 'name', 'email', 'is_admin', 'is_trainer', 'email_verified_at', 'must_change_password'])
                ->withQueryString()->through($this->account(...)),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/UserEditor', ['account' => null]);
    }

    public function edit(User $user): Response
    {
        return Inertia::render('admin/UserEditor', ['account' => $this->account($user)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->accounts->create($request->only(['name', 'email', 'role', 'verified']));

        return to_route('admin.users.edit', $user);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->accounts->update($user, $request->only(['name', 'email', 'role', 'verified']));

        return to_route('admin.users.edit', $user);
    }

    public function setTemporaryPassword(Request $request, User $user): RedirectResponse
    {
        $this->accounts->setTemporaryPassword($user, $request->only(['password', 'password_confirmation']));

        return to_route('admin.users.edit', $user);
    }

    public function sendPasswordLink(User $user): RedirectResponse
    {
        $status = $this->accounts->sendPasswordLink($user);
        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['passwordLink' => __($status)]);
        }

        return to_route('admin.users.edit', $user);
    }

    /** @return array<string, mixed> */
    private function account(User $user): array
    {
        return [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email,
            'role' => UserAdministration::role($user), 'verified' => $user->hasVerifiedEmail(),
            'must_change_password' => (bool) $user->must_change_password,
        ];
    }
}
