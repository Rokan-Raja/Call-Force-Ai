<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\AuditLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_wallet_transactions_are_captured_as_transaction_category(): void
    {
        $client = User::factory()->client()->create();
        $organization = Organization::factory()->create(['owner_user_id' => $client->id]);
        $wallet = Wallet::query()->create(['organization_id' => $organization->id, 'balance' => '0.00']);

        WalletTransaction::query()->create([
            'wallet_id' => $wallet->id,
            'type' => 'credit',
            'amount' => '10.00',
            'balance_after' => '10.00',
            'description' => 'Credits from Test',
            'reference' => 'package_purchase:1',
            'created_at' => now(),
        ]);

        $log = AuditLog::query()->where('event', 'wallet_transaction.created')->first();

        $this->assertNotNull($log);
        $this->assertSame(AuditLog::CATEGORY_TRANSACTION, $log->category);
        $this->assertSame('10.00', $log->new_values['amount']);
    }

    public function test_model_update_records_old_and_new_values(): void
    {
        $client = User::factory()->client()->create();
        $organization = Organization::factory()->create(['owner_user_id' => $client->id]);
        $wallet = Wallet::query()->create(['organization_id' => $organization->id, 'balance' => '5.00']);

        $wallet->update(['balance' => '12.50']);

        $log = AuditLog::query()->where('event', 'wallet.updated')->first();

        $this->assertNotNull($log);
        $this->assertSame('5.00', $log->old_values['balance']);
        $this->assertSame('12.50', $log->new_values['balance']);
    }

    public function test_sensitive_properties_are_redacted(): void
    {
        $log = app(AuditLogService::class)->log(
            'test.sensitive',
            properties: [
                'password' => 'plain',
                'api_token' => 'abc',
                'nested' => ['card_number' => '4111'],
            ],
        );

        $this->assertSame('[redacted]', $log->properties['password']);
        $this->assertSame('[redacted]', $log->properties['api_token']);
        $this->assertSame('[redacted]', $log->properties['nested']['card_number']);
    }

    public function test_invalid_webhook_is_audited_as_system(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test_placeholder']);

        $this->postJson('/api/webhooks/stripe', ['id' => 'evt_invalid'], ['Stripe-Signature' => 'invalid'])
            ->assertBadRequest();

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'webhook.invalid',
            'category' => AuditLog::CATEGORY_SYSTEM,
            'actor_type' => AuditLog::ACTOR_WEBHOOK,
        ]);
    }

    public function test_audit_log_api_filters_by_category(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        AuditLog::query()->create(['event' => 'payment.test', 'category' => 'transaction', 'created_at' => now()]);
        AuditLog::query()->create(['event' => 'auth.test', 'category' => 'auth', 'created_at' => now()]);

        $this->actingAs($superAdmin, 'admin');

        $response = $this->getJson('/api/v1/admin/audit-logs?category=transaction')->assertOk();

        $data = $response->json('data.data');
        $this->assertCount(1, $data);
        $this->assertSame('transaction', $data[0]['category']);
    }
}
