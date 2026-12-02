<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsurePasswordSessionIsCurrent;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => CheckRole::class,
        ]);
        // OnlyOffice Document Server POSTs callbacks and chat questions without a session/CSRF token.
        $middleware->validateCsrfTokens(except: [
            'onlyoffice/callback/*',
            'onlyoffice/ask/*',
        ]);
        // After session start → picks the signed-in user's language.
        $middleware->web(append: [
            AddSecurityHeaders::class,
            SetLocale::class,
            EnsureUserIsActive::class,
            EnsurePasswordSessionIsCurrent::class,
            \App\Http\Middleware\RequirePasswordChange::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
