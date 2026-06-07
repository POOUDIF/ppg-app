<?php

namespace App\Http\Middleware;

use Closure;

class CheckRole
{
    /**
     * Usage: middleware('role:admin') or middleware('role:super_admin,admin')
     */
    public function handle($request, Closure $next, string ...$roles)
    {
        $user = auth()->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->role) {
            abort(403, 'Akses ditolak: tidak memiliki role.');
        }

        if (in_array($user->role->slug, $roles)) {
            return $next($request);
        }

        // super_admin bypasses all role checks
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        abort(403, 'Akses ditolak: role tidak memiliki izin.');
    }
}
