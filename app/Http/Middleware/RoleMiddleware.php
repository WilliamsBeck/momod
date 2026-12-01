<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    // Dipakai di route: ->middleware('role:master') atau ->middleware('role:master,admin')
    // $roles berisi daftar role yang diizinkan, diambil dari teks setelah "role:".
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles)) {
            abort(403);
        }

        return $next($request);
    }
}
