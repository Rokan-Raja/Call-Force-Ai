<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_clients_are_redirected_to_the_client_portal_from_root()
    {
        $this->actingAs(User::factory()->client()->create())
            ->get('/')
            ->assertRedirect('/app');
    }

    public function test_guest_client_portal_requests_redirect_to_client_login()
    {
        $this->get('/app')->assertRedirect('/login');
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('pages/public/LandingPage'));
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('pages/auth/LoginPage'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $this->actingAs(User::factory()->create());

        $this->get('/app')->assertOk();
    }

    public function test_admin_users_cannot_access_the_client_portal()
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::SuperAdmin]));

        $this->get('/app')->assertForbidden();
    }

    public function test_admin_panel_redirects_guests_to_its_login()
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_users_can_visit_the_admin_panel()
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::SuperAdmin]), 'admin');

        $this->get('/admin')->assertOk();
    }

    public function test_admin_dashboard_displays_metrics_and_monthly_chart(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create(), 'admin');

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Platform dashboard')
            ->assertSee('dashboard-stats')
            ->assertSee('dashboard-chart');
    }

    public function test_client_users_cannot_visit_the_admin_panel()
    {
        $this->actingAs(User::factory()->create(), 'admin');

        $this->get('/admin')->assertForbidden();
    }
}
