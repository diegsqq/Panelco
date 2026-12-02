<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Users on a temporary or default password can only reach the
 * password form (and sign out) until they choose their own.
 */
class RequirePasswordChange
{
    private const ALLOWED = ['settings.security', 'settings.password', 'logout', 'two-factor.*', 'settings.theme'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password && ! $request->routeIs(...self::ALLOWED)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Choose a new password before you continue.'], 423);
            }

            return redirect()->route('settings.security')
                ->with('warning', 'You signed in with a temporary password. Choose a new one to continue.');
        }

        return $next($request);
    }
}
