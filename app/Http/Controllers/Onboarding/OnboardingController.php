<?php

namespace App\Http\Controllers\Onboarding;

use App\Http\Controllers\Controller;
use App\Http\Requests\Onboarding\OnboardingRequest;
use App\Models\User;
use App\Services\OnboardingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class OnboardingController extends Controller
{
    public function store(OnboardingRequest $request, OnboardingService $service): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('web');

        $user = $service->complete($user, $request->validated());

        return ApiResponse::success([
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'onboarding_completed' => $user->onboardingCompleted(),
            'organization_id' => $user->organization?->getKey(),
        ], 'Onboarding complete.');
    }
}
