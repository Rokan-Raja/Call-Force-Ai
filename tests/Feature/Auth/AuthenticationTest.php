<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_login_page_is_available_while_registration_and_settings_remain_removed(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('features/auth/LoginPage'));

        foreach (['/register', '/forgot-password', '/settings/profile'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    public function test_client_api_login_returns_the_standard_success_envelope(): void
    {
        $user = User::factory()->client()->create();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJson([
                'message' => 'Login successful.',
                'error' => false,
                'data' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'role' => 'client',
                ],
            ]);

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_client_api_login_returns_standard_error_for_invalid_credentials(): void
    {
        $this->postJson('/api/login', [
            'email' => 'missing@example.com',
            'password' => 'wrong-password',
        ])
            ->assertUnauthorized()
            ->assertJson([
                'message' => 'Invalid credentials.',
                'data' => null,
                'error' => true,
            ]);

        $this->assertGuest('web');
    }

    public function test_client_api_login_returns_validation_errors_in_data(): void
    {
        $this->postJson('/api/login', [
            'email' => 'not-an-email',
            'password' => 'password',
        ])
            ->assertUnprocessable()
            ->assertJsonStructure([
                'message',
                'data' => ['email'],
                'error',
            ])
            ->assertJsonPath('error', true);
    }

    public function test_client_api_logout_returns_the_standard_success_envelope(): void
    {
        $user = User::factory()->client()->create();

        $this->actingAs($user, 'web')
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJson([
                'message' => 'Logout successful.',
                'data' => null,
                'error' => false,
            ]);

        $this->assertGuest('web');
    }

    public function test_staff_users_cannot_use_client_api_login(): void
    {
        $staff = User::factory()->finance()->create();

        $this->postJson('/api/login', [
            'email' => $staff->email,
            'password' => 'password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('error', true);

        $this->assertGuest('web');
    }
}
