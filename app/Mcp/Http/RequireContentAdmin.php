<?php

namespace App\Mcp\Http;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Server\Registrar;
use Symfony\Component\HttpFoundation\Response;

class RequireContentAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->bearerToken(), 401);

        $user = $request->user('api');
        abort_unless($user instanceof User, 401);

        Gate::forUser($user)->authorize('manage-learning-content');
        abort_unless($user->tokenCan(Registrar::OAUTH_SCOPE), 403);

        return $next($request);
    }
}
