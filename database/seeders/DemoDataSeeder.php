<?php

namespace Database\Seeders;

use App\Enums\AgentCallType;
use App\Enums\AgentDirection;
use App\Enums\AgentStatus;
use App\Enums\CampaignContactStatus;
use App\Enums\CampaignStatus;
use App\Enums\OrganizationStatus;
use App\Enums\PackagePurchaseStatus;
use App\Enums\PackageStatus;
use App\Enums\UserRole;
use App\Models\Agent;
use App\Models\CallTransaction;
use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Models\Organization;
use App\Models\Package;
use App\Models\PackagePurchase;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    private const ORGANIZATION_COUNT = 50;

    private const AGENTS_PER_ORGANIZATION = 4;

    private const TRANSACTION_TARGET = 20000;

    private const TRANSACTION_INSERT_CHUNK = 100;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo data may only be seeded in local or testing environments.');
        }

        $clients = [];
        $organizations = [];
        $agents = [];
        $agentsByOrganization = [];

        for ($organizationNumber = 1; $organizationNumber <= self::ORGANIZATION_COUNT; $organizationNumber++) {
            $client = $this->clientFor($organizationNumber);
            $organization = $this->organizationFor($client, $organizationNumber);

            $client->clientProfile()->firstOrCreate([], [
                'phone' => $this->phoneNumber(6000 + $organizationNumber),
                'country' => 'US',
                'timezone' => $organizationNumber % 2 === 0 ? 'America/Los_Angeles' : 'America/New_York',
                'company_size' => $organizationNumber % 3 === 0 ? '51-200' : '11-50',
                'use_case' => 'Outbound sales and customer follow-up',
            ]);

            $organization->wallet()->firstOrCreate([], ['balance' => '0.00']);

            $clients[] = $client;
            $organizations[] = $organization;
            $agentsByOrganization[$organizationNumber - 1] = [];

            for ($agentNumber = 1; $agentNumber <= self::AGENTS_PER_ORGANIZATION; $agentNumber++) {
                $agent = $this->agentFor($organization, $organizationNumber, $agentNumber);
                $agents[] = $agent;
                $agentsByOrganization[$organizationNumber - 1][] = $agent;
            }
        }

        $packages = $this->seedPackages();
        $this->seedPackagePurchases($organizations, $packages);
        $this->seedCallTransactions($agents);
        $this->seedCampaigns($clients, $organizations, $agentsByOrganization);
    }

    private function clientFor(int $number): User
    {
        $email = sprintf('demo.client%02d@example.com', $number);
        $client = User::query()->firstOrNew(['email' => $email]);
        $client->forceFill([
            'name' => sprintf('Demo Client %02d', $number),
            'role' => UserRole::Client,
            'password' => 'password',
            'onboarding_completed_at' => $client->onboarding_completed_at ?? now(),
            'email_verified_at' => $client->email_verified_at ?? now(),
        ]);
        $client->save();

        return $client;
    }

    private function organizationFor(User $client, int $number): Organization
    {
        $organization = Organization::withTrashed()->firstOrNew([
            'owner_user_id' => $client->getKey(),
        ]);

        if (! $organization->exists) {
            $organization->forceFill([
                'name' => sprintf('Demo Organization %02d', $number),
                'status' => OrganizationStatus::Active,
                'contact_name' => $client->name,
                'contact_email' => sprintf('demo.organization%02d@example.test', $number),
                'contact_phone' => $this->phoneNumber(7000 + $number),
                'sms_enabled' => $number % 2 === 0,
                'call_transfer_enabled' => $number % 3 === 0,
                'caller_memory_enabled' => $number % 4 === 0,
            ])->save();
        }

        if ($organization->trashed()) {
            $organization->restore();
        }

        return $organization;
    }

    private function agentFor(Organization $organization, int $organizationNumber, int $agentNumber): Agent
    {
        $phone = $this->phoneNumber(5000 + (($organizationNumber - 1) * self::AGENTS_PER_ORGANIZATION) + $agentNumber);
        $agent = Agent::withTrashed()->firstOrNew([
            'organization_id' => $organization->getKey(),
            'phone_number' => $phone,
        ]);

        if (! $agent->exists) {
            $agent->forceFill([
                'name' => sprintf('Demo Agent %02d-%d', $organizationNumber, $agentNumber),
                'voice' => $agentNumber % 2 === 0 ? 'voice-default' : 'voice-demo',
                'languages' => ['en-US'],
                'status' => AgentStatus::Active,
                'direction' => $agentNumber === self::AGENTS_PER_ORGANIZATION
                    ? AgentDirection::Inbound
                    : AgentDirection::Outbound,
                'call_type' => $agentNumber % 2 === 0 ? AgentCallType::Web : AgentCallType::Sip,
                'transfer_enabled' => false,
                'transfer_number' => null,
            ])->save();
        }

        if ($agent->trashed()) {
            $agent->restore();
        }

        return $agent;
    }

    /**
     * @return list<Package>
     */
    private function seedPackages(): array
    {
        $tiers = [
            [
                'name' => 'Starter Credits',
                'description' => 'A one-time top-up for teams piloting their first voice agent and outbound campaign.',
                'price' => '25.00',
                'credits' => '25.00',
            ],
            [
                'name' => 'Growth Credits',
                'description' => 'Extra wallet credits for regular follow-ups and multiple active calling workflows.',
                'price' => '100.00',
                'credits' => '110.00',
            ],
            [
                'name' => 'Scale Credits',
                'description' => 'A larger one-time balance for teams running high-volume campaigns across agents.',
                'price' => '250.00',
                'credits' => '300.00',
            ],
        ];
        $packages = [];

        foreach ($tiers as $tier) {
            $package = Package::withTrashed()->firstOrNew(['name' => $tier['name']]);

            if ($package->trashed()) {
                $package->restore();
            }

            $package->forceFill([
                ...$tier,
                'status' => PackageStatus::Active,
            ])->save();

            $packages[] = $package;
        }

        return $packages;
    }

    /**
     * @param  list<Organization>  $organizations
     * @param  list<Package>  $packages
     */
    private function seedPackagePurchases(array $organizations, array $packages): void
    {
        $currency = strtolower((string) config('services.stripe.currency', 'usd'));

        foreach (array_slice($organizations, 0, 12) as $index => $organization) {
            $package = $packages[$index % count($packages)];
            $reference = sprintf('demo-package-purchase-%02d', $index + 1);
            $purchasedAt = now()->subDays($index + 2);

            DB::transaction(function () use ($organization, $package, $currency, $reference, $purchasedAt): void {
                PackagePurchase::query()->firstOrCreate(
                    ['gateway' => 'demo', 'gateway_reference' => $reference],
                    [
                        'organization_id' => $organization->getKey(),
                        'package_id' => $package->getKey(),
                        'amount' => $package->price,
                        'currency' => $currency,
                        'credits' => $package->credits,
                        'status' => PackagePurchaseStatus::Completed,
                        'purchased_at' => $purchasedAt,
                    ],
                );

                $wallet = Wallet::query()
                    ->where('organization_id', $organization->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $walletTransaction = WalletTransaction::query()
                    ->where('reference', $reference)
                    ->first();

                if ($walletTransaction) {
                    return;
                }

                $balanceAfter = number_format(
                    (float) $wallet->balance + (float) $package->credits,
                    2,
                    '.',
                    '',
                );

                WalletTransaction::query()->create([
                    'wallet_id' => $wallet->getKey(),
                    'type' => 'credit',
                    'amount' => $package->credits,
                    'balance_after' => $balanceAfter,
                    'description' => 'Demo purchase: '.$package->name,
                    'reference' => $reference,
                    'created_at' => $purchasedAt,
                ]);
                $wallet->update(['balance' => $balanceAfter]);
            });
        }
    }

    /**
     * @param  list<Agent>  $agents
     */
    private function seedCallTransactions(array $agents): void
    {
        if ($agents === []) {
            throw new RuntimeException('Demo call transactions require seeded agents.');
        }

        $missing = max(0, self::TRANSACTION_TARGET - CallTransaction::query()->count());

        if ($missing === 0) {
            return;
        }

        $now = now();
        $rows = [];
        $offset = CallTransaction::query()->count();

        for ($row = 0; $row < $missing; $row++) {
            $sequence = $offset + $row;
            $agent = $agents[$sequence % count($agents)];
            $occurredAt = $now->copy()
                ->startOfDay()
                ->subDays($sequence % 365)
                ->addSeconds(($sequence * 359) % 86400);
            $costCents = 50 + (($sequence * 19) % 1950);
            $profitCents = 10 + (($sequence * 31) % 5000);

            $rows[] = [
                'organization_id' => $agent->organization_id,
                'agent_id' => $agent->getKey(),
                'cost' => $this->moneyFromCents($costCents),
                'revenue' => $this->moneyFromCents($costCents + $profitCents),
                'occurred_at' => $occurredAt->toDateTimeString(),
                'created_at' => $occurredAt->toDateTimeString(),
                'updated_at' => $occurredAt->toDateTimeString(),
            ];

            if (count($rows) === self::TRANSACTION_INSERT_CHUNK) {
                DB::table('call_transactions')->insert($rows);
                $rows = [];
            }
        }

        if ($rows !== []) {
            DB::table('call_transactions')->insert($rows);
        }
    }

    /**
     * @param  list<User>  $clients
     * @param  list<Organization>  $organizations
     * @param  array<int, list<Agent>>  $agentsByOrganization
     */
    private function seedCampaigns(array $clients, array $organizations, array $agentsByOrganization): void
    {
        foreach ([0, 1, 2] as $index) {
            $campaign = Campaign::query()->firstOrCreate(
                [
                    'organization_id' => $organizations[$index]->getKey(),
                    'name' => 'Demo completed campaign',
                ],
                [
                    'agent_id' => $agentsByOrganization[$index][0]->getKey(),
                    'created_by' => $clients[$index]->getKey(),
                    'outbound_number' => $agentsByOrganization[$index][0]->phone_number,
                    'status' => CampaignStatus::Completed,
                    'started_at' => now()->subDays(10 + $index),
                    'completed_at' => now()->subDays(9 + $index),
                ],
            );

            $this->seedCompletedContacts($campaign, $organizations[$index], $index);
        }

        $index = 3;
        $agent = $agentsByOrganization[$index][0];
        $campaign = Campaign::query()->firstOrCreate(
            [
                'organization_id' => $organizations[$index]->getKey(),
                'name' => 'Demo stopped campaign',
            ],
            [
                'agent_id' => $agent->getKey(),
                'created_by' => $clients[$index]->getKey(),
                'outbound_number' => $agent->phone_number,
                'status' => CampaignStatus::Stopped,
                'started_at' => now()->subDays(3),
                'stopped_at' => now()->subDays(2),
            ],
        );

        foreach (range(1, 5) as $contactNumber) {
            $phone = $this->phoneNumber(1000 + ($index * 10) + $contactNumber);
            CampaignContact::query()->firstOrCreate(
                ['campaign_id' => $campaign->getKey(), 'phone' => $phone],
                [
                    'organization_id' => $organizations[$index]->getKey(),
                    'name' => sprintf('Demo Contact %02d', $contactNumber),
                    'context' => 'Sample contact cancelled when the campaign was stopped.',
                    'custom_data' => ['source' => 'demo', 'segment' => 'follow-up'],
                    'status' => CampaignContactStatus::Cancelled,
                    'attempts' => 0,
                    'duration_seconds' => 0,
                    'ended_at' => $campaign->stopped_at,
                ],
            );
        }
    }

    private function seedCompletedContacts(Campaign $campaign, Organization $organization, int $campaignIndex): void
    {
        $statuses = [
            CampaignContactStatus::Ended,
            CampaignContactStatus::Unanswered,
            CampaignContactStatus::Declined,
            CampaignContactStatus::Ended,
            CampaignContactStatus::Failed,
        ];

        foreach ($statuses as $index => $status) {
            $phone = $this->phoneNumber(1000 + ($campaignIndex * 10) + $index + 1);
            $startedAt = now()->subDays(10 + $campaignIndex)->addMinutes($index * 3);

            CampaignContact::query()->firstOrCreate(
                ['campaign_id' => $campaign->getKey(), 'phone' => $phone],
                [
                    'organization_id' => $organization->getKey(),
                    'name' => sprintf('Demo Contact %02d', $index + 1),
                    'context' => 'Sample contact for campaign reporting.',
                    'custom_data' => ['source' => 'demo', 'segment' => 'prospect'],
                    'status' => $status,
                    'attempts' => 1,
                    'duration_seconds' => $status === CampaignContactStatus::Ended ? 42 + $index : 0,
                    'failure_reason' => $status === CampaignContactStatus::Failed
                        ? 'Sample simulated call failure.'
                        : null,
                    'started_at' => $startedAt,
                    'ended_at' => $startedAt->copy()->addSeconds(42 + $index),
                ],
            );
        }
    }

    private function phoneNumber(int $number): string
    {
        return '+1202555'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }

    private function moneyFromCents(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }
}
