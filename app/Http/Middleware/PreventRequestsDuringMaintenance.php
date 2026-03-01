<?php

// NOTE: This class is dead code left over from the Laravel 10 skeleton.
// It is no longer registered anywhere (the HTTP Kernel was removed in the L11 upgrade).
// Do NOT reference this class in custom routes or middleware configuration.
// Safe to delete once confirmed unused.

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance as Middleware;

class PreventRequestsDuringMaintenance extends Middleware
{
    /**
     * The URIs that should be reachable while maintenance mode is enabled.
     *
     * @var array<int, string>
     */
    protected $except = [
        //
    ];
}
