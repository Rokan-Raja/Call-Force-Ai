<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminRolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_staff_roles_can_access_the_admin_panel(): void
    {
        foreach ([UserRole::SuperAdmin, UserRole::Finance, UserRole::Support] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user, 'admin');
            $this->get('/admin')->assertOk();
            auth()->guard('admin')->logout();
        }
    }

    public function test_client_cannot_access_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Client]), 'admin');

        $this->get('/admin')->assertForbidden();
    }

    public function test_role_permissions_use_the_expected_matrix(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $finance = User::factory()->create(['role' => UserRole::Finance]);
        $support = User::factory()->create(['role' => UserRole::Support]);

        $this->assertTrue(Gate::forUser($superAdmin)->allows('manage-staff'));
        $this->assertFalse(Gate::forUser($finance)->allows('manage-staff'));
        $this->assertFalse(Gate::forUser($support)->allows('manage-staff'));

        $this->assertTrue(Gate::forUser($finance)->allows('manage-payments'));
        $this->assertTrue(Gate::forUser($finance)->allows('view-finance'));
        $this->assertFalse(Gate::forUser($support)->allows('view-finance'));

        $this->assertTrue(Gate::forUser($support)->allows('manage-agents'));
        $this->assertTrue(Gate::forUser($support)->allows('manage-campaigns'));
        $this->assertFalse(Gate::forUser($finance)->allows('manage-campaigns'));
    }

    public function test_staff_role_middleware_denies_wrong_roles(): void
    {
        Route::get('/test/finance-only', fn () => 'ok')
            ->middleware(['auth:web', 'staff:finance']);

        $this->actingAs(User::factory()->create(['role' => UserRole::Support]));
        $this->get('/test/finance-only')->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => UserRole::Finance]));
        $this->get('/test/finance-only')->assertOk();
    }

    public function test_staff_cannot_access_the_client_portal(): void
    {
        foreach ([UserRole::SuperAdmin, UserRole::Finance, UserRole::Support] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]), 'web');
            $this->get('/app')->assertForbidden();
        }
    }

    public function test_staff_users_cannot_change_their_role_through_user_mass_assignment(): void
    {
        $user = new User([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password',
            'role' => UserRole::SuperAdmin,
        ]);

        $this->assertArrayNotHasKey('role', $user->getAttributes());
    }

    public function test_client_credentials_cannot_log_in_through_the_admin_panel(): void
    {
        $client = User::factory()->create([
            'email' => 'client-admin-login@example.com',
            'password' => 'password',
            'role' => UserRole::Client,
        ]);

        $this->post('/admin/login', [
            'email' => $client->email,
            'password' => 'password',
        ]);

        $this->assertGuest('admin');
    }

    public function test_staff_api_profile_requires_staff_authentication(): void
    {
        $finance = User::factory()->create([
            'email' => 'finance-api@example.com',
            'role' => UserRole::Finance,
        ]);

        $this->actingAs($finance, 'admin')
            ->getJson('/api/admin/me')
            ->assertOk()
            ->assertJson([
                'message' => '',
                'error' => false,
                'data' => [
                    'id' => $finance->id,
                    'email' => $finance->email,
                    'role' => UserRole::Finance->value,
                ],
            ]);
    }

    public function test_client_cannot_access_staff_api_profile(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);

        $this->actingAs($client, 'admin')
            ->getJson('/api/admin/me')
            ->assertForbidden()
            ->assertJson([
                'message' => 'Forbidden.',
                'data' => null,
                'error' => true,
            ]);
    }

    public function test_unauthenticated_staff_api_request_returns_standard_error(): void
    {
        $this->getJson('/api/admin/me')
            ->assertUnauthorized()
            ->assertJson([
                'message' => 'Unauthenticated.',
                'data' => null,
                'error' => true,
            ]);
    }

    public function test_api_validation_errors_use_the_standard_response(): void
    {
        Route::post('/api/test-validation', function (\Illuminate\Http\Request $request) {
            $request->validate([
                'email' => ['required', 'email'],
            ]);

            return ApiResponse::success();
        });

        $this->postJson('/api/test-validation', ['email' => 'invalid'])
            ->assertUnprocessable()
            ->assertJsonStructure([
                'message',
                'data' => ['email'],
                'error',
            ])
            ->assertJson([
                'error' => true,
                'data' => [
                    'email' => ['The email field must be a valid email address.'],
                ],
            ]);
    }
}
