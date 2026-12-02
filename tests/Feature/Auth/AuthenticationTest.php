<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen()
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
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

    public function test_json_login_at_the_existing_login_route_returns_the_standard_envelope(): void
    {
        $user = User::factory()->client()->create();

        $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJson([
                'message' => 'Login successful.',
                'error' => false,
                'data' => [
                    'email' => $user->email,
                    'role' => 'client',
                ],
            ]);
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

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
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
