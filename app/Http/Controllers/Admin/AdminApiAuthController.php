<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AdminApiLoginRequest;
use App\Services\AuditLogService;
use App\Services\TwoFactorService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminApiAuthController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly TwoFactorService $twoFactor,
    ) {}

    public function login(AdminApiLoginRequest $request): JsonResponse
    {
        $guard = Auth::guard('admin');

        if (! $guard->attempt($request->only('email', 'password'))) {
            return ApiResponse::error(null, 'Invalid credentials.', 401);
        }

        $user = $guard->user();

        if (! $user?->isStaff()) {
            $guard->logout();

            return ApiResponse::error(null, 'Invalid credentials.', 401);
        }

        if ($user->hasTwoFactorEnabled() && ! $this->twoFactor->verify($user, (string) $request->input('two_factor_code', ''))) {
            $guard->logout();

            return ApiResponse::error(null, 'Two-factor authentication code required.', 401);
        }

        $request->session()->regenerate();

        $this->audit->log('admin.login', 'Staff signed in.', $user);

        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
        ], 'Login successful.');
    }

    public function logout(Request $request): JsonResponse
    {
        $this->audit->log('admin.logout', 'Staff signed out.', $request->authUser());

        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return ApiResponse::success(null, 'Logout successful.');
    }
}
