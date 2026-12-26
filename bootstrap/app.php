<?php

use App\Http\Middleware\EnsureParentRole;
use App\Http\Middleware\EnsureUserRole;
use App\Http\Middleware\RestrictParentFromStaffAndStudent;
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
        $middleware->web(append: [
            SetLocale::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'login',
            'register',
            'logout',
            'parent/login',
        ]);

        $middleware->alias([
            'role' => class_exists(EnsureUserRole::class)
                ? EnsureUserRole::class
                : EnsureParentRole::class,
            'parent.only' => EnsureParentRole::class,
            'no.parent.escape' => RestrictParentFromStaffAndStudent::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();