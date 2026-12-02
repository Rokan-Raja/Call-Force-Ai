<?php

namespace Tests\Feature;

use App\Filament\Resources\CallTransactions\Pages\ListCallTransactions;
use App\Filament\Resources\OrganizationFinancials\Pages\ListOrganizationFinancials;
use App\Models\Agent;
use App\Models\CallTransaction;
use App\Models\Organization;
use App\Models\User;
use App\Services\FinanceReportService;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FinanceModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_pages_are_limited_to_finance_and_super_admin(): void
    {
        $finance = User::factory()->finance()->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $support = User::factory()->support()->create();
        $client = User::factory()->client()->create();

        foreach ([$finance, $superAdmin] as $staff) {
            $this->actingAs($staff, 'admin')
                ->get('/admin/call-transactions')
                ->assertOk();
            $this->actingAs($staff, 'admin')
                ->get('/admin/organization-financials')
                ->assertOk();
        }

        foreach ([$support, $client] as $unauthorized) {
            $this->actingAs($unauthorized, 'admin')
                ->get('/admin/call-transactions')
                ->assertForbidden();
            $this->actingAs($unauthorized, 'admin')
                ->get('/admin/organization-financials')
                ->assertForbidden();
        }
    }

    public function test_call_ledger_filters_by_organization_agent_date_and_profitability(): void
    {
        $organization = Organization::factory()->create();
        $otherOrganization = Organization::factory()->create();
        $agent = Agent::factory()->for($organization)->create();
        $otherAgent = Agent::factory()->for($organization)->create();
        $otherOrganizationAgent = Agent::factory()->for($otherOrganization)->create();
        $today = now()->startOfDay();

        $profitableCall = CallTransaction::factory()->create([
            'organization_id' => $organization->id,
            'agent_id' => $agent->id,
            'revenue' => '100.00',
            'cost' => '60.00',
            'occurred_at' => $today->copy()->addHours(23),
        ]);
        $lossCall = CallTransaction::factory()->create([
            'organization_id' => $organization->id,
            'agent_id' => $agent->id,
            'revenue' => '50.00',
            'cost' => '70.00',
            'occurred_at' => $today->copy()->addHours(12),
        ]);
        $otherAgentCall = CallTransaction::factory()->create([
            'organization_id' => $organization->id,
            'agent_id' => $otherAgent->id,
            'occurred_at' => $today->copy()->addHours(10),
        ]);
        $outOfRangeCall = CallTransaction::factory()->create([
            'organization_id' => $organization->id,
            'agent_id' => $agent->id,
            'occurred_at' => $today->copy()->addDay(),
        ]);
        $otherOrganizationCall = CallTransaction::factory()->create([
            'organization_id' => $otherOrganization->id,
            'agent_id' => $otherOrganizationAgent->id,
            'occurred_at' => $today->copy()->addHours(9),
        ]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->finance()->create(), 'admin');

        Livewire::test(ListCallTransactions::class)
            ->filterTable('organization_id', $organization->id)
            ->filterTable('agent_id', $agent->id)
            ->filterTable('occurred_at', [
                'from' => $today->toDateString(),
                'until' => $today->toDateString(),
            ])
            ->filterTable('profitability', 'profit')
            ->assertCanSeeTableRecords([$profitableCall])
            ->assertCanNotSeeTableRecords([
                $lossCall,
                $otherAgentCall,
                $outOfRangeCall,
                $otherOrganizationCall,
            ]);
    }

    public function test_profit_is_generated_and_organization_margin_handles_zero_revenue(): void
    {
        $profitableOrganization = Organization::factory()->create();
        $lossOrganization = Organization::factory()->create();
        $zeroRevenueOrganization = Organization::factory()->create();
        $agent = Agent::factory()->for($profitableOrganization)->create();
        $lossAgent = Agent::factory()->for($lossOrganization)->create();
        $zeroRevenueAgent = Agent::factory()->for($zeroRevenueOrganization)->create();

        $profitCall = CallTransaction::factory()->create([
            'organization_id' => $profitableOrganization->id,
            'agent_id' => $agent->id,
            'revenue' => '100.00',
            'cost' => '60.00',
        ]);
        CallTransaction::factory()->create([
            'organization_id' => $lossOrganization->id,
            'agent_id' => $lossAgent->id,
            'revenue' => '50.00',
            'cost' => '70.00',
        ]);
        CallTransaction::factory()->create([
            'organization_id' => $zeroRevenueOrganization->id,
            'agent_id' => $zeroRevenueAgent->id,
            'revenue' => '0.00',
            'cost' => '10.00',
        ]);

        $this->assertSame('40.00', $profitCall->fresh()->profit);
        $profitCall->update(['revenue' => '120.00']);
        $this->assertSame('60.00', $profitCall->fresh()->profit);

        $this->actingAs(User::factory()->finance()->create(), 'admin');
        $service = app(FinanceReportService::class);
        $profitableTotals = $service->organizationTotalsQuery()->whereKey($profitableOrganization->id)->firstOrFail();
        $lossTotals = $service->organizationTotalsQuery()->whereKey($lossOrganization->id)->firstOrFail();
        $zeroRevenueTotals = $service->organizationTotalsQuery()->whereKey($zeroRevenueOrganization->id)->firstOrFail();

        $this->assertEquals(120, $profitableTotals->revenue_total);
        $this->assertEquals(60, $profitableTotals->cost_total);
        $this->assertEquals(60, $profitableTotals->profit_total);
        $this->assertEquals(50, $profitableTotals->margin_percent);
        $this->assertEquals(-40, $lossTotals->margin_percent);
        $this->assertNull($zeroRevenueTotals->margin_percent);
    }

    public function test_organization_totals_can_be_filtered_to_profit_or_loss(): void
    {
        $profitOrganization = Organization::factory()->create();
        $lossOrganization = Organization::factory()->create();
        $profitAgent = Agent::factory()->for($profitOrganization)->create();
        $lossAgent = Agent::factory()->for($lossOrganization)->create();

        CallTransaction::factory()->create([
            'organization_id' => $profitOrganization->id,
            'agent_id' => $profitAgent->id,
            'revenue' => '100.00',
            'cost' => '60.00',
        ]);
        CallTransaction::factory()->create([
            'organization_id' => $lossOrganization->id,
            'agent_id' => $lossAgent->id,
            'revenue' => '50.00',
            'cost' => '70.00',
        ]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->finance()->create(), 'admin');

        Livewire::test(ListOrganizationFinancials::class)
            ->filterTable('profitability', 'profit')
            ->assertCanSeeTableRecords([$profitOrganization])
            ->assertCanNotSeeTableRecords([$lossOrganization]);

        Livewire::test(ListOrganizationFinancials::class)
            ->filterTable('profitability', 'loss')
            ->assertCanSeeTableRecords([$lossOrganization])
            ->assertCanNotSeeTableRecords([$profitOrganization]);
    }

    public function test_finance_csv_is_filtered_and_neutralizes_formula_cells(): void
    {
        $organization = Organization::factory()->create(['name' => '=2+2']);
        $agent = Agent::factory()->for($organization)->create(['name' => '@SUM(A1:A2)']);
        $transaction = CallTransaction::factory()->create([
            'organization_id' => $organization->id,
            'agent_id' => $agent->id,
            'revenue' => '100.00',
            'cost' => '60.00',
        ]);
        $excludedOrganization = Organization::factory()->create(['name' => 'Excluded finance record']);
        $excludedAgent = Agent::factory()->for($excludedOrganization)->create();
        CallTransaction::factory()->create([
            'organization_id' => $excludedOrganization->id,
            'agent_id' => $excludedAgent->id,
        ]);

        $this->actingAs(User::factory()->finance()->create(), 'admin');
        $service = app(FinanceReportService::class);
        $response = $service->exportCallLedger(
            $service->callLedgerQuery()->whereKey($transaction->id),
        );

        ob_start();
        $response->sendContent();
        $csv = ob_get_clean();

        $this->assertStringContainsString("'=2+2", $csv);
        $this->assertStringContainsString("'@SUM(A1:A2)", $csv);
        $this->assertStringContainsString('100.00,60.00,40.00', $csv);
        $this->assertStringNotContainsString('Excluded finance record', $csv);
    }

    public function test_support_is_denied_from_finance_reporting_service(): void
    {
        $this->actingAs(User::factory()->support()->create(), 'admin');
        $this->expectException(AuthorizationException::class);

        app(FinanceReportService::class)->callLedgerQuery();
    }
}
