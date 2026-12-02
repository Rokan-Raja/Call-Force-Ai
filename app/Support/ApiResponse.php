<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function success(
        mixed $data = null,
        string $message = '',
        int $status = 200,
    ): JsonResponse {
        return response()->json([
            'message' => $message,
            'data' => $data,
            'error' => false,
        ], $status);
    }

    public static function error(
        mixed $data = null,
        string $message = '',
        int $status = 400,
    ): JsonResponse {
        return response()->json([
            'message' => $message,
            'data' => $data,
            'error' => true,
        ], $status);
    }
}
