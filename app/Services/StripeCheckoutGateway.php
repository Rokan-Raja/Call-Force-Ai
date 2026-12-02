<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\PackagePurchase;
use RuntimeException;
use Stripe\Event;
use Stripe\StripeClient;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeCheckoutGateway
{
    /**
     * @return array{id: string, url: string}
     */
    public function createCheckoutSession(PackagePurchase $purchase, Organization $organization): array
    {
        $session = (new StripeClient(config('services.stripe.secret')))
            ->checkout
            ->sessions
            ->create([
                'mode' => 'payment',
                'client_reference_id' => (string) $purchase->getKey(),
                'metadata' => [
                    'package_purchase_id' => (string) $purchase->getKey(),
                    'organization_id' => (string) $organization->getKey(),
                ],
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => $purchase->currency,
                        'unit_amount' => StripePaymentService::toMinorUnits($purchase->amount),
                        'product_data' => [
                            'name' => $purchase->package->name,
                            'description' => $purchase->package->description ?: 'Call Force AI credits',
                        ],
                    ],
                ]],
                'success_url' => route('wallet.show').'?checkout=success&session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('wallet.show').'?checkout=cancelled',
            ]);

        if (! is_string($session->id) || ! is_string($session->url) || $session->url === '') {
            throw new UnexpectedValueException('Stripe did not return a valid Checkout session.');
        }

        return [
            'id' => $session->id,
            'url' => $session->url,
        ];
    }

    public function constructWebhookEvent(string $payload, string $signature): Event
    {
        $secret = config('services.stripe.webhook_secret');

        if (! is_string($secret) || $secret === '') {
            throw new RuntimeException('Stripe webhook secret is not configured.');
        }

        return Webhook::constructEvent(
            $payload,
            $signature,
            $secret,
        );
    }
}
