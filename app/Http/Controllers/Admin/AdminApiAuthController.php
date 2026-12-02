<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AdminApiLoginRequest;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminApiAuthController extends Controller
{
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

        $request->session()->regenerate();

        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
        ], 'Login successful.');
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return ApiResponse::success(null, 'Logout successful.');
    }
}
