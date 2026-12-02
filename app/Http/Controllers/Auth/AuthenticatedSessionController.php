<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): JsonResponse
    {
        if (! $request->attemptAuthentication()) {
            return ApiResponse::error(null, 'Invalid credentials.', 401);
        }

        $request->session()->regenerate();
        $user = Auth::guard('web')->user();

        $token = $user->createToken('client');

        $this->audit->log('auth.login', 'Client signed in.', $user, properties: [
            'token_id' => $token->accessToken->getKey(),
        ], category: 'auth');

        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'token' => $token->plainTextToken,
        ], 'Login successful.');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): JsonResponse
    {
        $bearer = $request->bearerToken();
        $token = $bearer !== null ? PersonalAccessToken::findToken($bearer) : null;

        if ($token !== null) {
            $token->delete();
        }

        $this->audit->log('auth.logout', 'Client signed out.', $request->authUser(), properties: [
            'token_id' => $token?->getKey(),
            'token_revoked' => $token !== null,
        ], category: 'auth');

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return ApiResponse::success(null, 'Logout successful.');
    }
}
