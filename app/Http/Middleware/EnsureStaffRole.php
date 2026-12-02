<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user('admin') ?? $request->user('web') ?? $request->user();
        $role = $user?->role;

        abort_unless(
            $role instanceof UserRole
                && $role->isStaff()
                && (count($roles) === 0 || in_array($role->value, $roles, true)),
            403
        );

        return $next($request);
    }
}
