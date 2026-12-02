<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('admin');

        if ($user && $user->isStaff() && $user->hasTwoFactorEnabled()) {
            $verifiedFor = $request->session()->get('two_factor_verified');

            if ($verifiedFor !== $user->getKey() && ! $request->routeIs('filament.admin.auth.logout')) {
                return redirect()->route('two-factor.challenge');
            }
        }

        return $next($request);
    }
}
