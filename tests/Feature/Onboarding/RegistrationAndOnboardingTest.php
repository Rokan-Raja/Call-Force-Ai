<?php

namespace Tests\Feature\Onboarding;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RegistrationAndOnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_signup_page_is_available_to_guests(): void
    {
        $this->get('/signup')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('pages/auth/SignupPage'));
    }

    public function test_public_pages_are_available_to_guests(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('pages/public/LandingPage'));
        $this->get('/pricing')->assertOk()->assertInertia(fn (Assert $page) => $page->component('pages/public/PricingPage'));
        $this->get('/about')->assertOk()->assertInertia(fn (Assert $page) => $page->component('pages/public/AboutPage'));
    }

    public function test_register_creates_a_client_and_logs_them_in(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Rokan',
            'email' => 'rokan@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJson([
                'message' => 'Registration successful.',
                'error' => false,
                'data' => [
                    'name' => 'Rokan',
                    'email' => 'rokan@example.com',
                    'role' => 'client',
                    'onboarding_completed' => false,
                ],
            ]);

        $user = User::firstWhere('email', 'rokan@example.com');

        $this->assertNotNull($user);
        $this->assertSame('client', $user->role->value);
        $this->assertNull($user->onboarding_completed_at);
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_register_rejects_duplicate_email(): void
    {
        User::factory()->client()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/register', [
            'name' => 'Rokan',
            'email' => 'taken@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'data' => ['email'], 'error'])
            ->assertJsonPath('error', true);
    }

    public function test_register_rejects_a_short_password(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Rokan',
            'email' => 'short@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])
            ->assertUnprocessable()
            ->assertJsonStructure(['data' => ['password']]);
    }

    public function test_onboarding_creates_profile_organization_and_wallet(): void
    {
        $user = User::factory()->client()->create(['onboarding_completed_at' => null]);

        $this->actingAs($user, 'web')
            ->postJson('/api/onboarding', [
                'organization_name' => 'Acme Inc.',
                'contact_phone' => '+14155550123',
                'country' => 'US',
                'timezone' => 'America/New_York',
                'company_size' => '11-50',
                'use_case' => 'sales',
            ])
            ->assertOk()
            ->assertJson([
                'message' => 'Onboarding complete.',
                'error' => false,
                'data' => [
                    'onboarding_completed' => true,
                    'role' => 'client',
                ],
            ]);

        $user->refresh();

        $this->assertNotNull($user->onboarding_completed_at);
        $this->assertSame('Acme Inc.', $user->organization->name);
        $this->assertSame($user->getKey(), $user->organization->owner_user_id);
        $this->assertDatabaseHas('client_profiles', [
            'user_id' => $user->getKey(),
            'phone' => '+14155550123',
            'country' => 'US',
            'company_size' => '11-50',
            'use_case' => 'sales',
        ]);
        $this->assertDatabaseHas('wallets', [
            'organization_id' => $user->organization->getKey(),
            'balance' => '0.00',
        ]);
    }

    public function test_onboarding_rejects_an_invalid_phone_format(): void
    {
        $user = User::factory()->client()->create(['onboarding_completed_at' => null]);

        $this->actingAs($user, 'web')
            ->postJson('/api/onboarding', [
                'organization_name' => 'Acme Inc.',
                'contact_phone' => '4155550123',
                'country' => 'US',
                'timezone' => 'America/New_York',
                'company_size' => '11-50',
                'use_case' => 'sales',
            ])
            ->assertUnprocessable()
            ->assertJsonStructure(['data' => ['contact_phone']]);
    }

    public function test_staff_cannot_use_the_client_onboarding_endpoint(): void
    {
        $staff = User::factory()->finance()->create();

        $this->actingAs($staff, 'web')
            ->postJson('/api/onboarding', [
                'organization_name' => 'Acme Inc.',
                'contact_phone' => '+14155550123',
                'country' => 'US',
                'timezone' => 'America/New_York',
                'company_size' => '11-50',
                'use_case' => 'sales',
            ])
            ->assertForbidden()
            ->assertJsonPath('error', true);
    }

    public function test_incomplete_clients_are_redirected_to_onboarding(): void
    {
        $user = User::factory()->client()->create(['onboarding_completed_at' => null]);

        $this->actingAs($user, 'web')
            ->get('/app')
            ->assertRedirect(route('onboarding'));
    }

    public function test_incomplete_clients_cannot_use_versioned_api(): void
    {
        $user = User::factory()->client()->create(['onboarding_completed_at' => null]);

        $this->actingAs($user, 'web')
            ->getJson('/api/v1/campaigns')
            ->assertForbidden()
            ->assertJson([
                'error' => true,
                'data' => ['onboarding_required' => true],
            ]);
    }

    public function test_onboarded_clients_can_reach_the_portal(): void
    {
        $user = User::factory()->client()->create(['onboarding_completed_at' => now()]);

        $this->actingAs($user, 'web')
            ->get('/app')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('pages/dashboard/DashboardPage'));
    }
}
