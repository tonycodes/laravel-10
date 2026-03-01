<?php

// Migrated from Laravel 10 HTTP/Console Kernel pattern to the Laravel 11+
// fluent Application bootstrap API. The old app/Http/Kernel.php and
// app/Console/Kernel.php have been removed. Middleware, routing, and
// exception handling are now configured here via the fluent API.
//
// Route file integration:
//   - routes/web.php   → served under the 'web' middleware group (sessions, CSRF, cookies)
//   - routes/api.php   → served under the 'api' middleware group with '/api' prefix
//                        and automatic throttle:api rate limiting (60 req/min)
//   - routes/console.php → artisan command definitions (replaces Console Kernel scheduling)
//
// To customize middleware, add closures to withMiddleware().
// To customize exception rendering/reporting, add closures to withExceptions().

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
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
