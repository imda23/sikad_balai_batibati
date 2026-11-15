<?php

use App\Http\Middleware\EnsureActiveSession;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Log;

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
        $exceptions->report(function (Throwable $exception): void {
            Log::error('Application exception', [
                'exception_type' => $exception::class,
                'file' => str_replace('\\', '/', str_replace(base_path().DIRECTORY_SEPARATOR, '', $exception->getFile())),
                'line' => $exception->getLine(),
            ]);
        })->stop();
    })->create();
