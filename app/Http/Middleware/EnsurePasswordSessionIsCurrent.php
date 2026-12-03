<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordSessionIsCurrent
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->getAuthPassword()) {
            return $next($request);
        }

        $sessionKey = self::sessionKey($user);
        $fingerprint = self::fingerprint($user);
        $storedFingerprint = $request->session()->get($sessionKey);

        if ($storedFingerprint !== null && ! hash_equals($fingerprint, $storedFingerprint)) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Your password has changed. Sign in again.']);
        }

        if ($storedFingerprint === null) {
            $request->session()->put($sessionKey, $fingerprint);
        }

        return $next($request);
    }

    public static function sessionKey(Authenticatable $user): string
    {
        return 'password_fingerprint_'.$user->getAuthIdentifier();
    }

    public static function fingerprint(Authenticatable $user): string
    {
        return hash_hmac('sha256', $user->getAuthPassword(), (string) config('app.key'));
    }
}
