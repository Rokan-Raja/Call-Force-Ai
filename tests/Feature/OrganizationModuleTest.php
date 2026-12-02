<?php

namespace Tests\Feature;

use App\Enums\OrganizationStatus;
use App\Filament\Resources\Organizations\Pages\CreateOrganization;
use App\Filament\Resources\Organizations\Pages\ListOrganizations;
use App\Filament\Resources\Organizations\Pages\ViewOrganization;
use App\Filament\Resources\Organizations\RelationManagers\AgentsRelationManager;
use App\Models\Agent;
use App\Models\Organization;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\OrganizationService;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class OrganizationModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_can_view_organizations_but_only_support_and_super_admin_can_manage_them(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $finance = User::factory()->finance()->create();
        $support = User::factory()->support()->create();
        $client = User::factory()->client()->create();

        foreach ([$superAdmin, $finance, $support] as $staff) {
            $this->actingAs($staff, 'admin')
                ->get('/admin/organizations')
                ->assertOk();
        }

        $this->assertTrue(Gate::forUser($finance)->allows('view-organizations'));
        $this->assertFalse(Gate::forUser($finance)->allows('manage-organizations'));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('manage-organizations'));
        $this->assertTrue(Gate::forUser($support)->allows('manage-organizations'));

        $this->actingAs($finance, 'admin')
            ->get('/admin/organizations/create')
            ->assertForbidden();

        $this->actingAs($client, 'admin')
            ->get('/admin/organizations')
            ->assertForbidden();
    }

    public function test_create_and_update_persist_organization_data_and_initialize_wallet(): void
    {
        $this->actingAs(User::factory()->support()->create(), 'admin');
        $service = app(OrganizationService::class);

        $organization = $service->create([
            'name' => 'Northwind',
            'status' => OrganizationStatus::Active->value,
            'contact_name' => 'Alex Example',
            'contact_email' => 'alex@example.test',
            'contact_phone' => '+1 555 0100',
            'sms_enabled' => true,
            'call_transfer_enabled' => false,
            'caller_memory_enabled' => true,
        ]);

        $this->assertSame('0.00', $organization->wallet->balance);
        $this->assertDatabaseHas('organizations', [
            'id' => $organization->id,
            'name' => 'Northwind',
            'contact_email' => 'alex@example.test',
            'sms_enabled' => true,
            'caller_memory_enabled' => true,
        ]);

        $service->update($organization, [
            'name' => 'Northwind Updated',
            'status' => OrganizationStatus::Inactive->value,
            'contact_name' => 'Alex Example',
            'contact_email' => 'alex@example.test',
            'contact_phone' => '+1 555 0100',
            'sms_enabled' => false,
            'call_transfer_enabled' => true,
            'caller_memory_enabled' => true,
        ]);

        $this->assertSame(OrganizationStatus::Inactive, $organization->fresh()->status);
        $this->assertDatabaseHas('wallets', [
            'organization_id' => $organization->id,
            'balance' => '0.00',
        ]);
    }

    public function test_organization_form_validates_required_name_and_contact_email(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->support()->create(), 'admin');

        Livewire::test(CreateOrganization::class)
            ->fillForm([
                'name' => '',
                'status' => OrganizationStatus::Active->value,
                'contact_email' => 'not-an-email',
            ])
            ->call('create')
            ->assertHasFormErrors([
                'name' => 'required',
                'contact_email' => 'email',
            ]);
    }

    public function test_list_filters_server_side_by_status_feature_and_created_date(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->support()->create(), 'admin');

        $matching = Organization::factory()->active()->create([
            'name' => 'Matching organization',
            'sms_enabled' => true,
            'created_at' => '2026-03-10 12:00:00',
        ]);
        $wrongStatus = Organization::factory()->inactive()->create([
            'name' => 'Wrong status',
            'sms_enabled' => true,
            'created_at' => '2026-03-10 12:00:00',
        ]);
        $wrongFeature = Organization::factory()->active()->create([
            'name' => 'Wrong feature',
            'sms_enabled' => false,
            'created_at' => '2026-03-10 12:00:00',
        ]);
        $wrongDate = Organization::factory()->active()->create([
            'name' => 'Wrong date',
            'sms_enabled' => true,
            'created_at' => '2026-03-11 00:00:00',
        ]);

        Livewire::test(ListOrganizations::class)
            ->filterTable('status', OrganizationStatus::Active->value)
            ->filterTable('sms_enabled', true)
            ->filterTable('created_at', [
                'created_from' => '2026-03-10',
                'created_until' => '2026-03-10',
            ])
            ->assertCanSeeTableRecords([$matching])
            ->assertCanNotSeeTableRecords([$wrongStatus, $wrongFeature, $wrongDate]);
    }

    public function test_organization_list_paginates_records_on_the_server(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->support()->create(), 'admin');

        $organizations = collect(range(1, 12))->map(
            fn (int $number): Organization => Organization::factory()->create([
                'name' => "Organization {$number}",
                'created_at' => now()->addSeconds($number),
            ]),
        );

        Livewire::test(ListOrganizations::class)
            ->assertCanSeeTableRecords($organizations->slice(2)->values())
            ->assertCanNotSeeTableRecords($organizations->take(2));
    }

    public function test_finance_cannot_create_or_change_organizations_through_the_service(): void
    {
        $organization = Organization::factory()->active()->create();
        $this->actingAs(User::factory()->finance()->create(), 'admin');
        $service = app(OrganizationService::class);

        try {
            $service->create(['name' => 'Unauthorized']);
            $this->fail('Finance unexpectedly created an organization.');
        } catch (AuthorizationException) {
            $this->assertDatabaseMissing('organizations', ['name' => 'Unauthorized']);
        }

        try {
            $service->setStatus([$organization], OrganizationStatus::Inactive);
            $this->fail('Finance unexpectedly changed an organization status.');
        } catch (AuthorizationException) {
            $this->assertSame(OrganizationStatus::Active, $organization->fresh()->status);
        }
    }

    public function test_bulk_status_delete_and_restore_actions_are_transactional_and_keep_records(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create(), 'admin');
        $organizations = Organization::factory()->count(2)->active()->create();
        $service = app(OrganizationService::class);

        $service->setStatus($organizations, OrganizationStatus::Inactive);
        $this->assertSame(
            2,
            Organization::query()->where('status', OrganizationStatus::Inactive->value)->count(),
        );

        $service->softDeleteMany($organizations);
        $this->assertSame(0, Organization::query()->count());
        $this->assertSame(2, Organization::withTrashed()->count());

        $service->restoreMany($organizations);
        $this->assertSame(2, Organization::query()->count());
    }

    public function test_export_streams_only_the_filtered_records_and_neutralizes_formula_cells(): void
    {
        $this->actingAs(User::factory()->finance()->create(), 'admin');
        $target = Organization::factory()->create([
            'name' => '=1+1',
            'contact_email' => '@SUM(A1:A2)',
        ]);
        Agent::factory()->for($target)->create();
        Organization::factory()->create(['name' => 'Excluded record']);

        $response = app(OrganizationService::class)->exportCsv(
            Organization::query()->whereKey($target->id),
        );

        ob_start();
        $response->sendContent();
        $csv = ob_get_clean();

        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringContainsString("'@SUM(A1:A2)", $csv);
        $this->assertStringNotContainsString('Northwind', $csv);
        $this->assertStringNotContainsString('Excluded record', $csv);
        $this->assertStringContainsString('1,0.00', $csv);
    }

    public function test_organization_detail_shows_related_agents_and_recent_wallet_transactions(): void
    {
        $organization = Organization::factory()->create(['name' => 'Details Org']);
        $agent = Agent::factory()->for($organization)->create(['name' => 'Details Agent']);
        $wallet = $organization->wallet()->create(['balance' => '42.50']);
        WalletTransaction::query()->create([
            'wallet_id' => $wallet->id,
            'type' => 'credit',
            'amount' => '42.50',
            'balance_after' => '42.50',
            'description' => 'Initial balance',
            'created_at' => now(),
        ]);

        $this->actingAs(User::factory()->support()->create(), 'admin')
            ->get('/admin/organizations/'.$organization->id)
            ->assertOk()
            ->assertSee('Details Org')
            ->assertSee('42.50')
            ->assertSee('Initial balance');

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(AgentsRelationManager::class, [
            'ownerRecord' => $organization,
            'pageClass' => ViewOrganization::class,
        ])->assertCanSeeTableRecords([$agent]);
    }
}
