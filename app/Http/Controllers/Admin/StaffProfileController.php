<?php

namespace App\Http\Controllers\Admin;

use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffProfileController
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user('admin');

        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
        ]);
    }
}
