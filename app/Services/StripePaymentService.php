<?php

namespace App\Services;

use App\Enums\PackagePurchaseStatus;
use App\Enums\PackageStatus;
use App\Models\Package;
use App\Models\PackagePurchase;
use App\Models\PaymentWebhookEvent;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Stripe\Event;
use Stripe\Exception\ApiErrorException;
use UnexpectedValueException;

class StripePaymentService
{
    public function __construct(
        private readonly StripeCheckoutGateway $gateway,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @return array{id: string, url: string}
     */
    public function startCheckout(User $user, Package $package): array
    {
        if (! filled(config('services.stripe.secret'))) {
            throw new RuntimeException('Stripe is not configured.');
        }

        $currency = $this->currency();

        if ($package->trashed() || $package->status !== PackageStatus::Active) {
            throw ValidationException::withMessages([
                'package_id' => 'The selected package is no longer available.',
            ]);
        }

        $organization = $user->organization()->first();

        if (! $organization) {
            throw new AuthorizationException('An organization must be assigned before making a purchase.');
        }

        Gate::authorize('create', [PackagePurchase::class, $organization]);

        if (! $organization->wallet()->exists()) {
            throw new RuntimeException('The organization wallet is not available.');
        }

        $purchase = DB::transaction(fn (): PackagePurchase => PackagePurchase::query()->create([
            'organization_id' => $organization->getKey(),
            'package_id' => $package->getKey(),
            'amount' => $package->price,
            'currency' => $currency,
            'credits' => $package->credits,
            'status' => PackagePurchaseStatus::Pending,
            'gateway' => 'stripe',
        ]));

        try {
            $session = $this->gateway->createCheckoutSession($purchase->load('package'), $organization);
        } catch (ApiErrorException|UnexpectedValueException $exception) {
            DB::transaction(function () use ($purchase): void {
                PackagePurchase::query()
                    ->whereKey($purchase->getKey())
                    ->where('status', PackagePurchaseStatus::Pending->value)
                    ->update([
                        'status' => PackagePurchaseStatus::Failed->value,
                        'updated_at' => now(),
                    ]);
            });

            throw $exception;
        }

        DB::transaction(function () use ($purchase, $session): void {
            $lockedPurchase = PackagePurchase::query()
                ->lockForUpdate()
                ->findOrFail($purchase->getKey());

            $lockedPurchase->update([
                'gateway_reference' => $session['id'],
            ]);
        });

        $this->audit->logAfterCommit(
            'payment.initiated',
            'Stripe checkout session created.',
            $purchase,
            properties: [
                'gateway' => 'stripe',
                'gateway_reference' => $session['id'],
                'amount' => $purchase->amount,
                'currency' => $purchase->currency,
                'credits' => $purchase->credits,
                'status' => PackagePurchaseStatus::Pending->value,
            ],
            category: 'transaction',
        );

        return $session;
    }

    public function processWebhook(Event $event): void
    {
        $supportedEvents = [
            'checkout.session.completed',
            'checkout.session.async_payment_succeeded',
            'checkout.session.async_payment_failed',
            'checkout.session.expired',
        ];

        if (! in_array($event->type, $supportedEvents, true)) {
            return;
        }

        DB::transaction(function () use ($event): void {
            $webhookEvent = PaymentWebhookEvent::query()->firstOrCreate(
                [
                    'gateway' => 'stripe',
                    'event_id' => $event->id,
                ],
                [
                    'event_type' => $event->type,
                    'processed_at' => now(),
                ],
            );

            if (! $webhookEvent->wasRecentlyCreated) {
                return;
            }

            $session = $event->data->object;
            $purchaseId = $session->metadata->package_purchase_id ?? null;

            if (! is_string($purchaseId) || ! ctype_digit($purchaseId)
                || (string) ($session->client_reference_id ?? '') !== $purchaseId) {
                throw new UnexpectedValueException('Stripe Checkout session metadata is invalid.');
            }

            $purchase = PackagePurchase::query()
                ->lockForUpdate()
                ->findOrFail((int) $purchaseId);

            $this->assertSessionMatchesPurchase($session, $purchase);

            if (in_array($event->type, [
                'checkout.session.completed',
                'checkout.session.async_payment_succeeded',
            ], true)) {
                if (($session->payment_status ?? null) === 'paid') {
                    $this->completePurchase($purchase);
                }

                return;
            }

            if ($purchase->status !== PackagePurchaseStatus::Pending) {
                return;
            }

            $newStatus = $event->type === 'checkout.session.expired'
                ? PackagePurchaseStatus::Expired
                : PackagePurchaseStatus::Failed;

            $purchase->update([
                'status' => $newStatus,
            ]);

            $this->audit->logAfterCommit(
                $newStatus === PackagePurchaseStatus::Expired ? 'payment.expired' : 'payment.failed',
                'Payment did not complete.',
                $purchase,
                properties: [
                    'gateway' => 'stripe',
                    'gateway_reference' => $purchase->gateway_reference,
                    'amount' => $purchase->amount,
                    'currency' => $purchase->currency,
                    'credits' => $purchase->credits,
                    'status' => $newStatus->value,
                ],
                category: 'transaction',
                oldValues: ['status' => PackagePurchaseStatus::Pending->value],
                newValues: ['status' => $newStatus->value],
            );
        });
    }

    public static function toMinorUnits(string $amount): int
    {
        if (! preg_match('/^(0|[1-9]\d*)\.(\d{2})$/', $amount, $matches)) {
            throw new UnexpectedValueException('Payment amounts must use two decimal places.');
        }

        return ((int) $matches[1] * 100) + (int) $matches[2];
    }

    private function assertSessionMatchesPurchase(object $session, PackagePurchase $purchase): void
    {
        if ($purchase->gateway !== 'stripe'
            || $purchase->gateway_reference !== $session->id
            || ($session->mode ?? null) !== 'payment'
            || ($session->currency ?? null) !== $purchase->currency
            || (int) ($session->amount_total ?? -1) !== self::toMinorUnits($purchase->amount)) {
            throw new UnexpectedValueException('Stripe Checkout session does not match the purchase.');
        }
    }

    private function currency(): string
    {
        $currency = strtolower((string) config('services.stripe.currency'));

        if ($currency !== 'usd') {
            throw new RuntimeException('Only USD package payments are currently supported.');
        }

        return $currency;
    }

    private function completePurchase(PackagePurchase $purchase): void
    {
        if ($purchase->status === PackagePurchaseStatus::Completed) {
            return;
        }

        if ($purchase->status !== PackagePurchaseStatus::Pending) {
            throw new UnexpectedValueException('A non-pending purchase cannot be completed.');
        }

        $wallet = Wallet::query()
            ->where('organization_id', $purchase->organization_id)
            ->lockForUpdate()
            ->firstOrFail();

        $newBalance = self::fromMinorUnits(
            self::toMinorUnits($wallet->balance) + self::toMinorUnits($purchase->credits),
        );

        $wallet->update(['balance' => $newBalance]);

        WalletTransaction::query()->create([
            'wallet_id' => $wallet->getKey(),
            'type' => 'credit',
            'amount' => $purchase->credits,
            'balance_after' => $newBalance,
            'description' => 'Credits from '.$purchase->package->name,
            'reference' => 'package_purchase:'.$purchase->getKey(),
            'created_at' => now(),
        ]);

        $purchase->update([
            'status' => PackagePurchaseStatus::Completed,
            'purchased_at' => now(),
        ]);

        $this->audit->logAfterCommit(
            'payment.succeeded',
            'Payment completed and wallet credited.',
            $purchase,
            properties: [
                'gateway' => 'stripe',
                'gateway_reference' => $purchase->gateway_reference,
                'amount' => $purchase->amount,
                'currency' => $purchase->currency,
                'credits' => $purchase->credits,
                'status' => PackagePurchaseStatus::Completed->value,
            ],
            category: 'transaction',
            oldValues: ['status' => PackagePurchaseStatus::Pending->value],
            newValues: ['status' => PackagePurchaseStatus::Completed->value],
        );
    }

    private static function fromMinorUnits(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
