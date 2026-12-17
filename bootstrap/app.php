<?php

use App\Http\Middleware\EnforcePersonalModeAccess;
use App\Http\Middleware\EnsureNotPlaceholder;
use App\Http\Middleware\EnsureUserRole;
use App\Http\Middleware\EnsureVisitorPagePassword;
use App\Http\Middleware\TrackUserAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            EnsureNotPlaceholder::class,
            EnforcePersonalModeAccess::class,
            TrackUserAccess::class,
        ]);

        $middleware->alias([
            'visitor.password' => EnsureVisitorPagePassword::class,
            'role' => EnsureUserRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
