<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\CallTransaction;
use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Models\Organization;
use App\Models\Package;
use App\Models\PackagePurchase;
use App\Models\User;
use App\Models\WalletTransaction;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_refuses_to_create_demo_credentials_outside_local_or_testing(): void
    {
        $this->app['env'] = 'production';
        $exception = null;

        try {
            $this->app->make(DatabaseSeeder::class)->run();
        } catch (RuntimeException $caught) {
            $exception = $caught;
        }

        $this->assertNotNull($exception);
        $this->assertSame('Demo data may only be seeded in local or testing environments.', $exception->getMessage());
        $this->assertDatabaseCount('users', 0);
    }

    public function test_database_seeder_creates_repeatable_demo_data_and_frontend_package_details(): void
    {
        config(['services.stripe.currency' => 'cad']);

        $this->seed(DatabaseSeeder::class);

        $counts = [
            Organization::query()->count(),
            Agent::query()->count(),
            CallTransaction::query()->count(),
            Package::query()->count(),
            PackagePurchase::query()->count(),
            Campaign::query()->count(),
            CampaignContact::query()->count(),
            WalletTransaction::query()->count(),
        ];

        $this->assertSame([50, 200, 20000, 3, 12, 4, 20, 12], $counts);
        $this->assertDatabaseHas('packages', [
            'name' => 'Growth Credits',
            'description' => 'Extra wallet credits for regular follow-ups and multiple active calling workflows.',
            'price' => '100.00',
            'credits' => '110.00',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('wallets', [
            'organization_id' => Organization::query()->firstOrFail()->getKey(),
            'balance' => '25.00',
        ]);
        $this->assertContains(
            'packages_status_deleted_price_idx',
            array_column(Schema::getIndexes('packages'), 'name'),
        );
        $this->assertContains(
            'agents_campaign_picker_idx',
            array_column(Schema::getIndexes('agents'), 'name'),
        );
        foreach ([
            ['organizations', 'organizations_deleted_created_idx'],
            ['agents', 'agents_deleted_updated_idx'],
            ['agents', 'agents_voice_idx'],
            ['packages', 'packages_deleted_updated_idx'],
            ['package_purchases', 'package_purchases_created_idx'],
            ['campaign_contacts', 'campaign_contacts_campaign_id_idx'],
            ['users', 'users_role_name_idx'],
            ['jobs', 'jobs_queue_available_idx'],
            ['jobs', 'jobs_queue_reserved_idx'],
            ['job_batches', 'job_batches_finished_at_idx'],
            ['failed_jobs', 'failed_jobs_failed_at_idx'],
            ['wallet_transactions', 'wallet_transactions_reference_idx'],
        ] as [$table, $index]) {
            $this->assertContains($index, array_column(Schema::getIndexes($table), 'name'));
        }

        $queryCount = 0;
        DB::listen(static function (QueryExecuted $query) use (&$queryCount): void {
            $queryCount++;
        });

        $pricingQueryStart = $queryCount;
        $this->get('/pricing')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('pages/public/PricingPage')
                ->where('currency', 'CAD')
                ->has('packages', 3)
                ->where('packages.0.name', 'Starter Credits')
                ->where('packages.1.name', 'Growth Credits')
                ->where('packages.1.description', 'Extra wallet credits for regular follow-ups and multiple active calling workflows.')
                ->where('packages.2.price', '250.00')
                ->where('packages.2.credits', '300.00'));
        $this->assertLessThanOrEqual(3, $queryCount - $pricingQueryStart);

        $landingQueryStart = $queryCount;
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('pages/public/LandingPage')
                ->where('currency', 'CAD')
                ->where('packages.0.name', 'Starter Credits'));
        $this->assertLessThanOrEqual(5, $queryCount - $landingQueryStart);

        $client = User::query()->where('email', 'demo.client01@example.com')->firstOrFail();
        $walletQueryStart = $queryCount;
        $this->actingAs($client)
            ->get('/app/wallet')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('pages/payments/WalletPage')
                ->where('currency', 'CAD')
                ->has('packages', 3)
                ->has('purchases', 1)
                ->where('packages.0.name', 'Starter Credits')
                ->where('packages.1.description', 'Extra wallet credits for regular follow-ups and multiple active calling workflows.'));
        $this->assertLessThanOrEqual(10, $queryCount - $walletQueryStart);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($counts, [
            Organization::query()->count(),
            Agent::query()->count(),
            CallTransaction::query()->count(),
            Package::query()->count(),
            PackagePurchase::query()->count(),
            Campaign::query()->count(),
            CampaignContact::query()->count(),
            WalletTransaction::query()->count(),
        ]);
    }
}
