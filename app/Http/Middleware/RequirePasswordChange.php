<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->must_change_password || $request->routeIs('password.change-required.*', 'logout')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Ändere zuerst dein temporäres Passwort.', 'url' => route('password.change-required.show')], 403);
        }

        if ($request->isMethod('GET')) {
            return redirect()->guest(route('password.change-required.show'));
        }

        return to_route('password.change-required.show', status: 303);
    }
}
