<?php

namespace Tests\Feature;

use App\Enums\PackagePurchaseStatus;
use App\Models\Organization;
use App\Models\Package;
use App\Models\PackagePurchase;
use App\Models\User;
use App\Models\Wallet;
use App\Services\OrganizationService;
use App\Services\StripeCheckoutGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PaymentsAndWalletTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_assign_an_unassigned_client_to_an_organization(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create(), 'admin');
        $client = User::factory()->client()->create();
        $organization = Organization::factory()->create();

        app(OrganizationService::class)->update($organization, [
            'owner_user_id' => $client->getKey(),
        ]);

        $this->assertSame($organization->getKey(), $client->fresh()->organization->getKey());
    }

    public function test_staff_cannot_assign_one_client_to_multiple_organizations(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create(), 'admin');
        $client = User::factory()->client()->create();
        $organization = Organization::factory()->create(['owner_user_id' => $client->getKey()]);
        $otherOrganization = Organization::factory()->create();

        try {
            app(OrganizationService::class)->update($otherOrganization, [
                'owner_user_id' => $client->getKey(),
            ]);
            $this->fail('A client was assigned to multiple organizations.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('owner_user_id', $exception->errors());
        }

        $this->assertNull($otherOrganization->fresh()->owner_user_id);
        $this->assertSame($organization->getKey(), $client->fresh()->organization->getKey());
    }

    public function test_client_checkout_uses_only_the_clients_owned_organization_and_snapshots_package_values(): void
    {
        $client = User::factory()->client()->create();
        $organization = $this->createClientOrganization($client);
        $otherOrganization = Organization::factory()->create();
        $package = Package::factory()->active()->create([
            'price' => '19.99',
            'credits' => '25.00',
        ]);
        config(['services.stripe.secret' => 'sk_test_placeholder']);

        $gateway = \Mockery::mock(StripeCheckoutGateway::class);
        $gateway->shouldReceive('createCheckoutSession')
            ->once()
            ->withArgs(fn (PackagePurchase $purchase, Organization $purchaseOrganization): bool => $purchase->organization_id === $organization->getKey()
                && $purchase->amount === '19.99'
                && $purchase->credits === '25.00'
                && $purchaseOrganization->is($organization))
            ->andReturn(['id' => 'cs_test_checkout', 'url' => 'https://checkout.stripe.test/session']);
        $this->app->instance(StripeCheckoutGateway::class, $gateway);

        $response = $this->actingAs($client)->postJson('/api/v1/payments/checkout', [
            'package_id' => $package->getKey(),
            'organization_id' => $otherOrganization->getKey(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('error', false)
            ->assertJsonPath('data.id', 'cs_test_checkout')
            ->assertJsonPath('data.url', 'https://checkout.stripe.test/session');

        $this->assertDatabaseHas('package_purchases', [
            'organization_id' => $organization->getKey(),
            'package_id' => $package->getKey(),
            'amount' => '19.99',
            'currency' => 'usd',
            'credits' => '25.00',
            'status' => PackagePurchaseStatus::Pending->value,
            'gateway' => 'stripe',
            'gateway_reference' => 'cs_test_checkout',
        ]);
    }

    public function test_staff_and_inactive_packages_cannot_start_client_checkout(): void
    {
        $staff = User::factory()->finance()->create();
        $package = Package::factory()->inactive()->create();

        $this->actingAs($staff)->postJson('/api/v1/payments/checkout', [
            'package_id' => $package->getKey(),
        ])->assertForbidden()
            ->assertJsonPath('error', true);

        $client = User::factory()->client()->create();
        $this->createClientOrganization($client);

        $this->actingAs($client)->postJson('/api/v1/payments/checkout', [
            'package_id' => $package->getKey(),
        ])->assertUnprocessable()
            ->assertJsonPath('error', true)
            ->assertJsonStructure(['message', 'data' => ['package_id'], 'error']);
    }

    public function test_signed_stripe_webhook_credits_wallet_once_for_duplicate_deliveries(): void
    {
        $client = User::factory()->client()->create();
        $organization = $this->createClientOrganization($client);
        $package = Package::factory()->active()->create([
            'name' => 'Credit Pack',
            'price' => '19.99',
            'credits' => '25.00',
        ]);
        $purchase = PackagePurchase::factory()
            ->for($organization)
            ->forPackage($package)
            ->pending()
            ->create([
                'amount' => '19.99',
                'currency' => 'usd',
                'credits' => '25.00',
                'gateway' => 'stripe',
                'gateway_reference' => 'cs_test_paid',
            ]);
        config([
            'services.stripe.secret' => 'sk_test_placeholder',
            'services.stripe.webhook_secret' => 'whsec_test_placeholder',
            'services.stripe.currency' => 'usd',
        ]);

        $payload = $this->checkoutEventPayload($purchase, 'evt_test_paid');
        $signature = $this->stripeSignature($payload, 'whsec_test_placeholder');

        $this->sendWebhook($payload, $signature)->assertOk()
            ->assertJsonPath('error', false);
        $this->sendWebhook($payload, $signature)->assertOk();
        $secondEventPayload = $this->checkoutEventPayload($purchase, 'evt_test_paid_followup');
        $this->sendWebhook(
            $secondEventPayload,
            $this->stripeSignature($secondEventPayload, 'whsec_test_placeholder'),
        )->assertOk();

        $this->assertSame(PackagePurchaseStatus::Completed, $purchase->fresh()->status);
        $this->assertSame('25.00', $organization->wallet->fresh()->balance);
        $this->assertDatabaseCount('wallet_transactions', 1);
        $this->assertDatabaseCount('payment_webhook_events', 2);
        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_id' => $organization->wallet->getKey(),
            'type' => 'credit',
            'amount' => '25.00',
            'balance_after' => '25.00',
            'reference' => 'package_purchase:'.$purchase->getKey(),
        ]);
    }

    public function test_paid_webhook_with_a_mismatched_amount_does_not_credit_the_wallet(): void
    {
        $client = User::factory()->client()->create();
        $organization = $this->createClientOrganization($client);
        $package = Package::factory()->active()->create([
            'price' => '19.99',
            'credits' => '25.00',
        ]);
        $purchase = PackagePurchase::factory()
            ->for($organization)
            ->forPackage($package)
            ->pending()
            ->create([
                'amount' => '19.99',
                'currency' => 'usd',
                'credits' => '25.00',
                'gateway' => 'stripe',
                'gateway_reference' => 'cs_test_wrong_amount',
            ]);
        config(['services.stripe.webhook_secret' => 'whsec_test_placeholder']);

        $payload = $this->checkoutEventPayload($purchase, 'evt_test_wrong_amount', 2000);

        $this->sendWebhook($payload, $this->stripeSignature($payload, 'whsec_test_placeholder'))
            ->assertStatus(500)
            ->assertJsonPath('error', true);

        $this->assertSame(PackagePurchaseStatus::Pending, $purchase->fresh()->status);
        $this->assertSame('0.00', $organization->wallet->fresh()->balance);
        $this->assertDatabaseCount('wallet_transactions', 0);
        $this->assertDatabaseCount('payment_webhook_events', 0);
    }

    public function test_invalid_stripe_signature_does_not_change_wallet_or_purchase(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test_placeholder']);

        $this->sendWebhook('{"id":"evt_invalid","type":"checkout.session.completed"}', 'invalid')
            ->assertBadRequest()
            ->assertJsonPath('error', true);

        $this->assertDatabaseCount('payment_webhook_events', 0);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    public function test_client_wallet_page_shows_only_the_clients_workspace(): void
    {
        $client = User::factory()->client()->create();
        $organization = $this->createClientOrganization($client);
        $otherOrganization = Organization::factory()->create(['name' => 'Private Workspace']);

        $response = $this->actingAs($client)->get('/app/wallet');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('features/payments/WalletPage')
                ->where('organization.name', $organization->name)
                ->where('wallet.balance', '0.00')
                ->missing('organization.owner_user_id'));

        $this->assertNotSame($organization->getKey(), $otherOrganization->getKey());
    }

    private function createClientOrganization(User $client): Organization
    {
        $organization = Organization::factory()->active()->create([
            'owner_user_id' => $client->getKey(),
        ]);

        Wallet::query()->create([
            'organization_id' => $organization->getKey(),
            'balance' => '0.00',
        ]);

        return $organization;
    }

    private function checkoutEventPayload(PackagePurchase $purchase, string $eventId, int $amountTotal = 1999): string
    {
        return json_encode([
            'id' => $eventId,
            'object' => 'event',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => $purchase->gateway_reference,
                    'object' => 'checkout.session',
                    'client_reference_id' => (string) $purchase->getKey(),
                    'metadata' => [
                        'package_purchase_id' => (string) $purchase->getKey(),
                    ],
                    'mode' => 'payment',
                    'payment_status' => 'paid',
                    'status' => 'complete',
                    'amount_total' => $amountTotal,
                    'currency' => 'usd',
                ],
            ],
        ], JSON_THROW_ON_ERROR);
    }

    private function sendWebhook(string $payload, string $signature)
    {
        return $this->call('POST', '/api/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $signature,
        ], $payload);
    }

    private function stripeSignature(string $payload, string $secret): string
    {
        $timestamp = time();
        $signedPayload = $timestamp.'.'.$payload;

        return 't='.$timestamp.',v1='.hash_hmac('sha256', $signedPayload, $secret);
    }
}
