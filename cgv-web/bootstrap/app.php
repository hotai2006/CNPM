<?php

use App\Http\Middleware\CgvAuthenticate;
use App\Http\Middleware\CgvRequireRole;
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
        $middleware->validateCsrfTokens(except: [
            'payos/webhook',
            'payment/gateway/webhook',
        ]);
        $middleware->alias([
            'auth.cgv' => CgvAuthenticate::class,
            'role.cgv' => CgvRequireRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
