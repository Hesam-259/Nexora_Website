<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\TotpService;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoFactorHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function enrollAdmin(): array
    {
        $admin = $this->makeUser('super_admin');
        $totp = app(TotpService::class);
        $this->actingAs($admin)->post(route('admin.security.start'))->assertRedirect();
        $admin->refresh();
        $code = $totp->currentCode($admin->two_factor_secret);
        $this->actingAs($admin)->post(route('admin.security.confirm'), ['code' => $code])->assertRedirect(route('admin.security.show'));
        $admin->refresh();
        $this->assertTrue($admin->two_factor_enabled);
        $recovery = session('two_factor_recovery_codes');
        $this->assertCount(8, $recovery);

        return [$admin, $totp, $recovery];
    }

    public function test_expired_two_factor_challenge_is_rejected_and_cleared(): void
    {
        [$admin, $totp] = $this->enrollAdmin();
        $this->post(route('logout'));
        $this->post(route('login.attempt'), ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));

        // Simulate an old pending challenge (older than the 5 minute TTL).
        $this->withSession(['two_factor_pending_at' => time() - 1000]);
        $nextCode = $totp->currentCode($admin->two_factor_secret, time() + 30);
        $response = $this->post(route('two-factor.verify'), ['code' => $nextCode]);
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNull(session('two_factor_pending_user_id'));
        $this->assertNull(session('two_factor_pending_at'));

        // The challenge page itself also rejects an expired session.
        $this->withSession([
            'two_factor_pending_user_id' => $admin->id,
            'two_factor_pending_remember' => false,
            'two_factor_pending_at' => time() - 1000,
        ]);
        $this->get(route('two-factor.challenge'))->assertRedirect(route('login'));
    }

    public function test_valid_challenge_clears_pending_state_and_normal_login_clears_stale_state(): void
    {
        [$admin, $totp] = $this->enrollAdmin();
        $this->post(route('logout'));
        $this->post(route('login.attempt'), ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));
        $this->assertNotNull(session('two_factor_pending_at'));
        $nextCode = $totp->currentCode($admin->two_factor_secret, time() + 30);
        $this->post(route('two-factor.verify'), ['code' => $nextCode])->assertRedirect(route('dashboard.index'));
        $this->assertAuthenticatedAs($admin);
        $this->assertNull(session('two_factor_pending_user_id'));
        $this->assertNull(session('two_factor_pending_remember'));
        $this->assertNull(session('two_factor_pending_at'));

        // A subsequent normal login (user without 2FA) clears any stale pending state.
        $customer = $this->makeUser();
        $this->post(route('logout'));
        $this->withSession(['two_factor_pending_user_id' => 99999, 'two_factor_pending_at' => time()]);
        $this->post(route('login.attempt'), ['email' => $customer->email, 'password' => 'password'])->assertRedirect(route('dashboard.index'));
        $this->assertAuthenticatedAs($customer);
        $this->assertNull(session('two_factor_pending_user_id'));
        $this->assertNull(session('two_factor_pending_at'));
    }

    public function test_totp_timestep_can_be_consumed_only_once_atomically(): void
    {
        $admin = $this->makeUser('super_admin');
        $timestep = intdiv(time(), 30) + 10;
        $service = app(TwoFactorService::class);

        $this->assertTrue($service->consumeTotp($admin, $timestep));
        $this->assertFalse($service->consumeTotp($admin->fresh(), $timestep));
        $this->assertFalse($service->consumeTotp($admin->fresh(), $timestep - 1));
        $this->assertSame($timestep, (int) $admin->fresh()->two_factor_last_timestep);
        $this->assertTrue($service->consumeTotp($admin->fresh(), $timestep + 1));
    }

    public function test_recovery_code_is_single_use_with_atomic_removal(): void
    {
        $admin = $this->makeUser('super_admin');
        $totp = app(TotpService::class);
        $codes = ['AAAA-BBBB', 'CCCC-DDDD'];
        $admin->forceFill([
            'two_factor_secret' => $totp->generateSecret(),
            'two_factor_enabled' => true,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $totp->hashRecoveryCodes($codes),
        ])->save();

        $service = app(TwoFactorService::class);
        $this->assertTrue($service->consumeRecoveryCode($admin->fresh(), 'AAAA-BBBB'));
        $this->assertFalse($service->consumeRecoveryCode($admin->fresh(), 'AAAA-BBBB'));
        $this->assertFalse($service->consumeRecoveryCode($admin->fresh(), 'aaaa-bbbb'));
        $this->assertCount(1, $admin->fresh()->two_factor_recovery_codes);
        $this->assertTrue($service->consumeRecoveryCode($admin->fresh(), 'cccc-dddd'));
        $this->assertCount(0, $admin->fresh()->two_factor_recovery_codes);
    }

    public function test_disable_with_recovery_code_requires_password_and_consumes_code_on_success(): void
    {
        [$admin, , $recovery] = $this->enrollAdmin();

        // Wrong password must not consume the recovery code.
        $this->actingAs($admin)->post(route('admin.security.disable'), [
            'password' => 'wrong-password', 'code' => $recovery[0],
        ])->assertSessionHasErrors('password');
        $this->assertTrue($admin->fresh()->two_factor_enabled);
        $this->assertCount(8, $admin->fresh()->two_factor_recovery_codes);

        $this->actingAs($admin)->post(route('admin.security.disable'), [
            'password' => 'password', 'code' => $recovery[0],
        ])->assertSessionHasNoErrors();
        $admin->refresh();
        $this->assertFalse($admin->two_factor_enabled);
        $this->assertNull($admin->two_factor_secret);
        $this->assertNull($admin->two_factor_recovery_codes);
        $this->assertTrue(AuditLog::where('action', 'security.2fa.disable')->where('user_id', $admin->id)->exists());
    }

    public function test_invalid_codes_are_rejected_and_failed_security_events_are_audited(): void
    {
        [$admin, , $recovery] = $this->enrollAdmin();
        $this->actingAs($admin)->post(route('admin.security.disable'), [
            'password' => 'password', 'code' => '000000-WRONG',
        ])->assertSessionHasErrors('code');
        $this->assertTrue($admin->fresh()->two_factor_enabled);
        $this->assertCount(8, $admin->fresh()->two_factor_recovery_codes);
        $this->assertTrue(AuditLog::where('action', 'security.2fa.disable_failed')->where('user_id', $admin->id)->exists());
        $this->assertCount(8, $recovery);
    }

    public function test_security_confirmation_endpoint_is_rate_limited(): void
    {
        $admin = $this->makeUser('super_admin');
        $this->actingAs($admin)->post(route('admin.security.start'))->assertRedirect();
        $last = null;
        for ($i = 0; $i < 11; $i++) {
            $last = $this->actingAs($admin)->post(route('admin.security.confirm'), ['code' => '000000']);
        }
        $last->assertStatus(429);
        $this->assertFalse($admin->fresh()->two_factor_enabled);
    }
}
