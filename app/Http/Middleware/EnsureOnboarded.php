<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboarded
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if ($user && $user->role === UserRole::Client && ! $user->onboardingCompleted()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return ApiResponse::error(
                    ['onboarding_required' => true],
                    'Complete onboarding to continue.',
                    403,
                );
            }

            return redirect()->route('onboarding');
        }

        return $next($request);
    }
}
