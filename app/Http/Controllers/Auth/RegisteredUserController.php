<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\RegistrationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class RegisteredUserController extends Controller
{
    public function store(RegisterRequest $request, RegistrationService $service): JsonResponse
    {
        $user = $service->register($request->validated());

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        $profile = $this->profile($user);
        $profile['token'] = $user->createToken('client')->plainTextToken;

        return ApiResponse::success($profile, 'Registration successful.', 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function profile(User $user): array
    {
        return [
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'onboarding_completed' => $user->onboardingCompleted(),
        ];
    }
}
