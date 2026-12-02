<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payments\CheckoutRequest;
use App\Models\Package;
use App\Services\StripePaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    public function __invoke(CheckoutRequest $request, StripePaymentService $payments): JsonResponse
    {
        $package = Package::query()->findOrFail($request->integer('package_id'));
        $session = $payments->startCheckout($request->user(), $package);

        return ApiResponse::success($session, 'Checkout session created.', 201);
    }
}
