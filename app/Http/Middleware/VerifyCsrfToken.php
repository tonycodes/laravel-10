<?php

// NOTE: This class is dead code left over from the Laravel 10 skeleton.
// It is no longer registered anywhere (the HTTP Kernel was removed in the L11 upgrade).
// Do NOT reference this class in custom routes or middleware configuration.
// Safe to delete once confirmed unused.

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        //
    ];
}
