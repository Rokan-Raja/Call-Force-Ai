<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Agent;
use App\Models\CallTransaction;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_call_transaction_factory_keeps_the_agent_and_organization_consistent(): void
    {
        $transaction = CallTransaction::factory()->create();

        $this->assertSame(
            $transaction->agent->organization_id,
            $transaction->organization_id
        );
    }

    public function test_dashboard_metrics_aggregate_status_and_current_month_financials(): void
    {
        $activeOrganization = Organization::factory()->active()->create();
        $inactiveOrganization = Organization::factory()->inactive()->create();
        $deletedOrganization = Organization::factory()->active()->create();
        Agent::factory()->for($deletedOrganization)->active()->create();
        $deletedOrganization->delete();

        $activeAgent = Agent::factory()->for($activeOrganization)->active()->create();
        Agent::factory()->for($inactiveOrganization)->inactive()->create();
        Agent::factory()->for($activeOrganization)->active()->create()->delete();

        CallTransaction::factory()->create([
            'organization_id' => $activeOrganization->id,
            'agent_id' => $activeAgent->id,
            'revenue' => 100,
            'cost' => 60,
            'occurred_at' => now(),
        ]);
        CallTransaction::factory()->create([
            'organization_id' => $activeOrganization->id,
            'agent_id' => $activeAgent->id,
            'revenue' => 20,
            'cost' => 35,
            'occurred_at' => now(),
        ]);
        CallTransaction::factory()->create([
            'organization_id' => $activeOrganization->id,
            'agent_id' => $activeAgent->id,
            'revenue' => 999,
            'cost' => 1,
            'occurred_at' => now()->startOfMonth()->subSecond(),
        ]);

        $this->actingAs(User::factory()->superAdmin()->create(), 'admin')
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJson([
                'message' => '',
                'error' => false,
                'data' => [
                    'organizations' => ['active' => 1, 'inactive' => 1],
                    'agents' => ['active' => 1, 'inactive' => 1],
                    'calls_this_month' => 2,
                    'financials_this_month' => [
                        'revenue' => 120,
                        'cost' => 95,
                        'profit' => 25,
                    ],
                ],
            ]);
    }

    public function test_dashboard_chart_contains_twelve_months_and_excludes_older_records(): void
    {
        $organization = Organization::factory()->create();
        $agent = Agent::factory()->for($organization)->create();

        CallTransaction::factory()->create([
            'organization_id' => $organization->id,
            'agent_id' => $agent->id,
            'revenue' => 100,
            'cost' => 40,
            'occurred_at' => now()->startOfMonth(),
        ]);
        CallTransaction::factory()->create([
            'organization_id' => $organization->id,
            'agent_id' => $agent->id,
            'revenue' => 500,
            'cost' => 100,
            'occurred_at' => now()->startOfMonth()->subMonths(13),
        ]);

        $this->actingAs(User::factory()->finance()->create(), 'admin')
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonCount(12, 'data.monthly_financials')
            ->assertJsonPath('data.monthly_financials.11.revenue', 100)
            ->assertJsonPath('data.monthly_financials.11.cost', 40);
    }

    public function test_all_staff_roles_can_view_dashboard_metrics_but_clients_cannot(): void
    {
        foreach ([UserRole::SuperAdmin, UserRole::Finance, UserRole::Support] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]), 'admin')
                ->getJson('/api/admin/dashboard')
                ->assertOk()
                ->assertJsonPath('error', false);
        }

        $this->actingAs(User::factory()->client()->create(), 'admin')
            ->getJson('/api/admin/dashboard')
            ->assertForbidden()
            ->assertJsonPath('error', true);
    }

    public function test_dashboard_api_requires_staff_authentication(): void
    {
        $this->getJson('/api/admin/dashboard')
            ->assertUnauthorized()
            ->assertJson([
                'message' => 'Unauthenticated.',
                'data' => null,
                'error' => true,
            ]);
    }
}
