<?php

namespace Tests\Feature;

use App\Enums\AgentCallType;
use App\Enums\AgentDirection;
use App\Enums\AgentStatus;
use App\Filament\Resources\Agents\Pages\CreateAgent;
use App\Filament\Resources\Agents\Pages\ListAgents;
use App\Models\Agent;
use App\Models\Organization;
use App\Models\User;
use App\Services\AgentService;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class AgentModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_staff_can_view_agents_but_only_support_and_super_admin_can_manage_them(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $finance = User::factory()->finance()->create();
        $support = User::factory()->support()->create();
        $client = User::factory()->client()->create();

        foreach ([$superAdmin, $finance, $support] as $staff) {
            $this->actingAs($staff, 'admin')
                ->get('/admin/agents')
                ->assertOk();
        }

        $this->assertTrue(Gate::forUser($finance)->allows('view-agents'));
        $this->assertFalse(Gate::forUser($finance)->allows('manage-agents'));
        $this->assertTrue(Gate::forUser($support)->allows('manage-agents'));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('manage-agents'));

        $this->actingAs($finance, 'admin')
            ->get('/admin/agents/create')
            ->assertForbidden();

        $this->actingAs($client, 'admin')
            ->get('/admin/agents')
            ->assertForbidden();
    }

    public function test_agent_form_requires_valid_e164_phone_and_transfer_number(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->support()->create(), 'admin');
        $organization = Organization::factory()->create();

        Livewire::test(CreateAgent::class)
            ->fillForm([
                'name' => 'Invalid phone agent',
                'organization_id' => $organization->id,
                'phone_number' => '2025550100',
                'voice' => 'voice-default',
                'languages' => ['english'],
                'status' => AgentStatus::Active->value,
                'direction' => AgentDirection::Inbound->value,
                'call_type' => AgentCallType::Web->value,
                'transfer_enabled' => true,
                'transfer_number' => '5550100',
            ])
            ->call('create')
            ->assertHasFormErrors([
                'phone_number' => 'regex',
                'languages.0' => 'regex',
                'transfer_number' => 'regex',
            ]);
    }

    public function test_valid_agent_form_creates_agent_with_configured_fields(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->support()->create(), 'admin');
        $organization = Organization::factory()->create();

        Livewire::test(CreateAgent::class)
            ->fillForm([
                'name' => 'Form Created Agent',
                'organization_id' => $organization->id,
                'phone_number' => '+12025550128',
                'voice' => 'voice-default',
                'languages' => ['en-US', 'es'],
                'status' => AgentStatus::Active->value,
                'direction' => AgentDirection::Outbound->value,
                'call_type' => AgentCallType::Sip->value,
                'transfer_enabled' => false,
                'transfer_number' => null,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('agents', [
            'organization_id' => $organization->id,
            'name' => 'Form Created Agent',
            'phone_number' => '+12025550128',
            'voice' => 'voice-default',
            'direction' => AgentDirection::Outbound->value,
            'call_type' => AgentCallType::Sip->value,
            'transfer_enabled' => false,
        ]);
    }

    public function test_agent_list_filters_by_organization_status_direction_and_call_type(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->support()->create(), 'admin');
        $organization = Organization::factory()->create();
        $otherOrganization = Organization::factory()->create();

        $matching = Agent::factory()
            ->for($organization)
            ->active()
            ->outbound()
            ->sip()
            ->create();
        $wrongOrganization = Agent::factory()
            ->for($otherOrganization)
            ->active()
            ->outbound()
            ->sip()
            ->create();
        $wrongStatus = Agent::factory()
            ->for($organization)
            ->inactive()
            ->outbound()
            ->sip()
            ->create();
        $wrongDirection = Agent::factory()
            ->for($organization)
            ->active()
            ->inbound()
            ->sip()
            ->create();
        $wrongCallType = Agent::factory()
            ->for($organization)
            ->active()
            ->outbound()
            ->web()
            ->create();

        Livewire::test(ListAgents::class)
            ->filterTable('organization_id', $organization->id)
            ->filterTable('status', AgentStatus::Active->value)
            ->filterTable('direction', AgentDirection::Outbound->value)
            ->filterTable('call_type', AgentCallType::Sip->value)
            ->assertCanSeeTableRecords([$matching])
            ->assertCanNotSeeTableRecords([
                $wrongOrganization,
                $wrongStatus,
                $wrongDirection,
                $wrongCallType,
            ]);
    }

    public function test_agent_service_creates_updates_and_normalizes_transfer_settings(): void
    {
        $this->actingAs(User::factory()->support()->create(), 'admin');
        $organization = Organization::factory()->create();
        $service = app(AgentService::class);

        $agent = $service->create([
            'organization_id' => $organization->id,
            'name' => 'Support Agent',
            'phone_number' => '+12025550123',
            'voice' => 'voice-default',
            'languages' => ['en-US', 'es'],
            'status' => AgentStatus::Active->value,
            'direction' => AgentDirection::Inbound->value,
            'call_type' => AgentCallType::Web->value,
            'transfer_enabled' => false,
            'transfer_number' => '+12025550124',
        ]);

        $this->assertNull($agent->transfer_number);
        $this->assertSame(['en-US', 'es'], $agent->languages);
        $this->assertSame(AgentDirection::Inbound, $agent->direction);

        $updated = $service->update($agent, [
            'organization_id' => $organization->id,
            'name' => 'Updated Support Agent',
            'phone_number' => '+12025550125',
            'voice' => 'voice-default',
            'languages' => ['en'],
            'status' => AgentStatus::Inactive->value,
            'direction' => AgentDirection::Outbound->value,
            'call_type' => AgentCallType::Sip->value,
            'transfer_enabled' => true,
            'transfer_number' => '+12025550126',
        ]);

        $this->assertSame('Updated Support Agent', $updated->name);
        $this->assertSame(AgentStatus::Inactive, $updated->status);
        $this->assertSame(AgentCallType::Sip, $updated->call_type);
        $this->assertSame('+12025550126', $updated->transfer_number);
        $this->assertSame($organization->id, $updated->organization->id);
    }

    public function test_finance_cannot_mutate_agents_through_the_service(): void
    {
        $organization = Organization::factory()->create();
        $agent = Agent::factory()->for($organization)->active()->create();
        $this->actingAs(User::factory()->finance()->create(), 'admin');
        $service = app(AgentService::class);

        try {
            $service->create([
                'organization_id' => $organization->id,
                'name' => 'Unauthorized Agent',
                'phone_number' => '+12025550127',
                'voice' => 'voice-default',
                'languages' => ['en'],
                'status' => AgentStatus::Active->value,
                'direction' => AgentDirection::Inbound->value,
                'call_type' => AgentCallType::Web->value,
                'transfer_enabled' => false,
            ]);
            $this->fail('Finance unexpectedly created an agent.');
        } catch (AuthorizationException) {
            $this->assertDatabaseMissing('agents', ['name' => 'Unauthorized Agent']);
        }

        try {
            $service->setStatus([$agent], AgentStatus::Inactive);
            $this->fail('Finance unexpectedly changed an agent status.');
        } catch (AuthorizationException) {
            $this->assertSame(AgentStatus::Active, $agent->fresh()->status);
        }
    }

    public function test_bulk_status_delete_and_restore_preserve_agent_history(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create(), 'admin');
        $organization = Organization::factory()->create();
        $agents = Agent::factory()->for($organization)->count(2)->active()->create();
        $service = app(AgentService::class);

        $service->setStatus($agents, AgentStatus::Inactive);
        $this->assertSame(
            2,
            Agent::query()->where('status', AgentStatus::Inactive->value)->count(),
        );

        $service->softDeleteMany($agents);
        $this->assertSame(0, Agent::query()->count());
        $this->assertSame(2, Agent::withTrashed()->count());

        $service->restoreMany($agents);
        $this->assertSame(2, Agent::query()->count());
    }
}
