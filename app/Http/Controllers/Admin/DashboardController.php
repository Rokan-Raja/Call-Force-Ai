<?php

namespace App\Http\Controllers\Admin;

use App\Services\DashboardMetricsService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class DashboardController
{
    public function __invoke(DashboardMetricsService $metrics): JsonResponse
    {
        return ApiResponse::success($metrics->metrics());
    }
}
