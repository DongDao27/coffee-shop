<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CheckApiAbility
{
    public function handle(Request $request, Closure $next)
    {
        $ability = match ($request->method()) {
            'GET', 'HEAD' => 'read',
            'POST' => 'create',
            'PUT', 'PATCH' => 'update',
            'DELETE' => 'delete',
            default => 'read',
        };
        abort_unless($request->user()?->tokenCan($ability), 403);

        if ($ability !== 'read') {
            Gate::authorize('manage-catalog');
        }

        return $next($request);
    }
}
