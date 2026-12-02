<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payments\CheckoutRequest;
use App\Models\Package;
use App\Models\User;
use App\Services\StripePaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class CheckoutController extends Controller
{
    public function __invoke(CheckoutRequest $request, StripePaymentService $payments): JsonResponse
    {
        $package = Package::query()->findOrFail($request->integer('package_id'));

        /** @var User $user */
        $user = $request->authUser();

        try {
            $session = $payments->startCheckout($user, $package);
        } catch (RuntimeException $exception) {
            return ApiResponse::error(null, $exception->getMessage(), 503);
        }

        return ApiResponse::success($session, 'Checkout session created.', 201);
    }
}
