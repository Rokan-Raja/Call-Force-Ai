<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Services\StripeCheckoutGateway;
use App\Services\StripePaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        StripeCheckoutGateway $gateway,
        StripePaymentService $payments,
    ): JsonResponse {
        try {
            $event = $gateway->constructWebhookEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
            );
        } catch (SignatureVerificationException|UnexpectedValueException) {
            return ApiResponse::error(null, 'Invalid Stripe webhook signature or payload.', 400);
        }

        $payments->processWebhook($event);

        return ApiResponse::success(null, 'Webhook received.');
    }
}
