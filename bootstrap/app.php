<?php

use App\Http\Middleware\EnsureActiveSession;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trimStrings(except: ['*.current_password', '*.password', '*.password_confirmation']);
        $middleware->prependToPriorityList(
            AuthenticatesRequests::class,
            EnsureActiveSession::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['data', 'components', 'snapshot', 'updates', 'current_password', 'password', 'password_confirmation']);
    })->create();
