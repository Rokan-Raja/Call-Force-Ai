<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\AdminUsers\AdminUserResource;
use App\Models\User;
use App\Services\AdminUserService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_admin_users_with_admin_roles(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $this->actingAs($superAdmin, 'admin');

        $user = app(AdminUserService::class)->create([
            'name' => 'New Support',
            'email' => 'new.support@example.com',
            'password' => 'password123',
            'role' => UserRole::Support,
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'new.support@example.com',
            'role' => UserRole::Support->value,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'admin_user.created',
            'user_id' => $superAdmin->id,
            'subject_id' => $user->id,
        ]);
    }

    public function test_role_options_exclude_the_client_role(): void
    {
        $options = AdminUserResource::adminRoleOptions();

        $this->assertArrayNotHasKey(UserRole::Client->value, $options);
        $this->assertArrayHasKey(UserRole::SuperAdmin->value, $options);
        $this->assertArrayHasKey(UserRole::Finance->value, $options);
        $this->assertArrayHasKey(UserRole::Support->value, $options);
    }

    public function test_finance_cannot_create_admin_users(): void
    {
        $finance = User::factory()->finance()->create();
        $this->actingAs($finance, 'admin');

        $this->expectException(AuthorizationException::class);

        app(AdminUserService::class)->create([
            'name' => 'Blocked',
            'email' => 'blocked@example.com',
            'password' => 'password123',
            'role' => UserRole::Support,
        ]);
    }

    public function test_admin_users_menu_is_only_visible_to_super_admin(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $finance = User::factory()->finance()->create();

        $this->actingAs($superAdmin, 'admin');
        $this->get('/admin/admin-users')->assertOk();

        auth()->guard('admin')->logout();

        $this->actingAs($finance, 'admin');
        $this->get('/admin/admin-users')->assertForbidden();
    }

    public function test_admin_users_list_excludes_clients(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $support = User::factory()->support()->create(['email' => 'listed.staff@example.com']);
        $client = User::factory()->client()->create(['email' => 'hidden.client@example.com']);

        $this->actingAs($superAdmin, 'admin');

        $this->get('/admin/admin-users')
            ->assertOk()
            ->assertSee($support->email)
            ->assertDontSee($client->email);
    }

    public function test_super_admin_cannot_delete_their_own_account(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $this->actingAs($superAdmin, 'admin');

        $this->expectException(HttpException::class);

        app(AdminUserService::class)->delete($superAdmin);
    }
}
