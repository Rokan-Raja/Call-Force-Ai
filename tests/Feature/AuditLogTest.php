<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_service_records_events_with_actor_and_subject(): void
    {
        $user = User::factory()->finance()->create();

        $this->actingAs($user, 'admin');

        $log = app(AuditLogService::class)->log(
            'package.test',
            'A test event occurred.',
            $user,
            ['key' => 'value'],
        );

        $this->assertDatabaseHas('audit_logs', [
            'id' => $log->id,
            'event' => 'package.test',
            'user_id' => $user->id,
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);

        $this->assertSame(['key' => 'value'], $log->fresh()->properties);
    }

    public function test_login_and_logout_are_audited(): void
    {
        $client = User::factory()->client()->create();

        $this->postJson('/api/login', [
            'email' => $client->email,
            'password' => 'password',
        ])->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'auth.login',
            'user_id' => $client->id,
        ]);

        $this->actingAs($client, 'web')->postJson('/api/logout')->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'auth.logout',
            'user_id' => $client->id,
        ]);
    }

    public function test_registration_is_audited(): void
    {
        $this->postJson('/api/register', [
            'name' => 'New Client',
            'email' => 'new-client@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated();

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'user.registered',
        ]);
    }

    public function test_audit_logs_are_only_visible_to_super_admins(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $finance = User::factory()->finance()->create();
        AuditLog::query()->create([
            'event' => 'test.event',
            'created_at' => now(),
        ]);

        $this->actingAs($superAdmin, 'admin');
        $this->get('/admin/audit-logs')->assertOk();

        auth()->guard('admin')->logout();

        $this->actingAs($finance, 'admin');
        $this->get('/admin/audit-logs')->assertForbidden();
    }

    public function test_laravel_log_viewer_is_only_visible_to_super_admins(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $finance = User::factory()->finance()->create();

        $this->actingAs($superAdmin, 'admin');
        $this->get('/admin/laravel-log-viewer')->assertOk();

        auth()->guard('admin')->logout();

        $this->actingAs($finance, 'admin');
        $this->get('/admin/laravel-log-viewer')->assertForbidden();
    }
}
