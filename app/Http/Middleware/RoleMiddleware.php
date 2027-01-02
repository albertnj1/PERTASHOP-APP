<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!auth()->check()) {
            return redirect('login');
        }

        $userRole = auth()->user()->role;
        $normalizedUserRole = in_array($userRole, ['super-admin', 'super_admin', 'superadmin'], true)
            ? 'super-admin'
            : $userRole;

        $normalizedRoles = array_map(function ($r) {
            return in_array($r, ['super-admin', 'super_admin', 'superadmin'], true) ? 'super-admin' : $r;
        }, $roles);

        if (in_array($userRole, $roles, true) || in_array($normalizedUserRole, $normalizedRoles, true)) {
            return $next($request);
        }

        abort(403, 'Anda tidak memiliki akses ke halaman ini.');
    }
}
