<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// Laravel 11+ unified application bootstrap.
// This single file replaces:
//   - app/Http/Kernel.php       (middleware registration)
//   - app/Console/Kernel.php    (schedule definition)
//   - app/Exceptions/Handler.php (exception rendering)
//   - app/Providers/RouteServiceProvider.php (route loading + rate limiting)
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up', // Built-in health check endpoint at GET /up
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Add custom global or route-group middleware here.
        // Framework defaults (CSRF, sessions, etc.) are applied automatically.
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Customise exception rendering or reporting here.
        // By default the framework handles all standard HTTP exceptions.
    })->create();
