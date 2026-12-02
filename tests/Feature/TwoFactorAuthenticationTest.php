<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FAQRCode\Google2FA;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function codeFor(string $secret): string
    {
        return app(Google2FA::class)->getCurrentOtp($secret);
    }

    public function test_staff_can_enable_two_factor_with_a_valid_code(): void
    {
        $staff = User::factory()->finance()->create();
        $service = app(TwoFactorService::class);

        $setup = $service->startSetup($staff);
        $this->assertNotEmpty($setup['qr_code']);

        $this->assertTrue($service->confirm($staff, $this->codeFor($setup['secret'])));

        $staff->refresh();
        $this->assertTrue($staff->hasTwoFactorEnabled());
        $this->assertNotEmpty($staff->two_factor_recovery_codes);
        $this->assertDatabaseHas('audit_logs', ['event' => 'two_factor.enabled']);
    }

    public function test_admin_api_login_requires_a_two_factor_code_when_enabled(): void
    {
        $staff = User::factory()->superAdmin()->create([
            'email' => 'twofactor-staff@example.com',
            'password' => 'correct-password',
        ]);

        $service = app(TwoFactorService::class);
        $setup = $service->startSetup($staff);
        $service->confirm($staff, $this->codeFor($setup['secret']));

        $this->postJson('/api/admin/login', [
            'email' => $staff->email,
            'password' => 'correct-password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Two-factor authentication code required.');

        $this->postJson('/api/admin/login', [
            'email' => $staff->email,
            'password' => 'correct-password',
            'two_factor_code' => $this->codeFor($setup['secret']),
        ])
            ->assertOk()
            ->assertJsonPath('error', false);
    }

    public function test_admin_panel_redirects_to_challenge_until_code_is_verified(): void
    {
        $staff = User::factory()->superAdmin()->create();
        $service = app(TwoFactorService::class);
        $setup = $service->startSetup($staff);
        $service->confirm($staff, $this->codeFor($setup['secret']));

        $this->actingAs($staff, 'admin');

        $this->get('/admin')->assertRedirect(route('two-factor.challenge'));

        $this->post('/two-factor/challenge', ['code' => $this->codeFor($setup['secret'])])
            ->assertRedirect('/admin');

        $this->get('/admin')->assertOk();
    }
}
