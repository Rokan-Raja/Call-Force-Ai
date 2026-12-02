<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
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
        AuditLogService $audit,
    ): JsonResponse {
        try {
            $event = $gateway->constructWebhookEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
            );
        } catch (SignatureVerificationException|UnexpectedValueException) {
            $audit->log(
                'webhook.invalid',
                'Rejected a webhook with an invalid signature or payload.',
                properties: ['gateway' => 'stripe'],
                category: 'system',
                actorType: 'webhook',
            );

            return ApiResponse::error(null, 'Invalid Stripe webhook signature or payload.', 400);
        }

        $audit->log(
            'webhook.received',
            'Received a Stripe webhook event.',
            properties: [
                'gateway' => 'stripe',
                'event_id' => $event->id,
                'event_type' => $event->type,
            ],
            category: 'system',
            actorType: 'webhook',
        );

        $payments->processWebhook($event);

        return ApiResponse::success(null, 'Webhook received.');
    }
}
