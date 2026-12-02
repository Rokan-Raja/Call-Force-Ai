<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VersionedApiFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_versioned_staff_dashboard_uses_the_standard_api_envelope(): void
    {
        $staff = User::factory()->finance()->create();

        $this->actingAs($staff, 'admin')
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'message',
                'data' => [
                    'organizations' => ['active', 'inactive'],
                    'agents' => ['active', 'inactive'],
                    'calls_this_month',
                    'financials_this_month' => ['revenue', 'cost', 'profit'],
                    'monthly_financials' => [
                        ['month', 'revenue', 'cost'],
                    ],
                ],
                'error',
            ])
            ->assertJsonPath('error', false);
    }

    public function test_versioned_staff_dashboard_requires_staff_authentication(): void
    {
        $this->getJson('/api/v1/admin/dashboard')
            ->assertUnauthorized()
            ->assertJson([
                'message' => 'Unauthenticated.',
                'data' => null,
                'error' => true,
            ]);
    }

    public function test_client_cannot_access_the_versioned_staff_dashboard(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client, 'admin')
            ->getJson('/api/v1/admin/dashboard')
            ->assertForbidden()
            ->assertJson([
                'message' => 'Forbidden.',
                'data' => null,
                'error' => true,
            ]);
    }

    public function test_existing_unversioned_dashboard_route_remains_available(): void
    {
        $staff = User::factory()->support()->create();

        $this->actingAs($staff, 'admin')
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('error', false);
    }
}
