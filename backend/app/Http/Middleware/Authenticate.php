<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * API-only application: never redirect unauthenticated requests.
     * The exception handler renders a JSON 401 for /api/* requests.
     */
    protected function redirectTo(Request $request): ?string
    {
        return null;
    }
}
