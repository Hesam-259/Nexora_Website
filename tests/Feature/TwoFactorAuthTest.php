<?php

namespace Tests\Feature;

use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TwoFactorAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_can_enroll_confirm_and_login_with_totp_with_replay_protection(): void
    {
        $admin = $this->makeUser('super_admin');
        $totp = app(TotpService::class);
        $this->actingAs($admin)->get(route('admin.security.show'))->assertOk();

        $this->actingAs($admin)->post(route('admin.security.start'))->assertRedirect();
        $admin->refresh();
        $this->assertNotEmpty($admin->two_factor_secret);
        $this->assertFalse($admin->two_factor_enabled);
        // Secret is encrypted at rest, not stored as plaintext.
        $raw = DB::table('users')->where('id', $admin->id)->value('two_factor_secret');
        $this->assertNotSame($admin->two_factor_secret, $raw);

        // Invalid confirmation code is rejected.
        $this->actingAs($admin)->post(route('admin.security.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertFalse($admin->fresh()->two_factor_enabled);

        $code = $totp->currentCode($admin->two_factor_secret);
        $this->actingAs($admin)->post(route('admin.security.confirm'), ['code' => $code])->assertRedirect(route('admin.security.show'));
        $admin->refresh();
        $this->assertTrue($admin->two_factor_enabled);
        $this->assertNotNull($admin->two_factor_confirmed_at);
        $this->assertCount(8, $admin->two_factor_recovery_codes);
        $recovery = session('two_factor_recovery_codes');
        $this->assertCount(8, $recovery);

        // Logout and login: password alone does not authenticate; challenge is required.
        $this->post(route('logout'));
        $this->post(route('login.attempt'), ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
        $this->get(route('two-factor.challenge'))->assertOk();

        // Use the next 30-second step (the confirmation code's step is already used).
        $nextCode = $totp->currentCode($admin->two_factor_secret, time() + 30);
        $this->post(route('two-factor.verify'), ['code' => $nextCode])->assertRedirect(route('dashboard.index'));
        $this->assertAuthenticatedAs($admin);

        // Same TOTP code cannot be replayed in a new login challenge.
        $this->post(route('logout'));
        $this->post(route('login.attempt'), ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));
        $this->post(route('two-factor.verify'), ['code' => $nextCode])->assertSessionHasErrors('code');
        $this->assertGuest();

        // A recovery code works once and is consumed.
        $this->post(route('two-factor.verify'), ['code' => $recovery[0]])->assertRedirect(route('dashboard.index'));
        $this->assertAuthenticatedAs($admin);
        $this->assertCount(7, $admin->fresh()->two_factor_recovery_codes);

        $this->post(route('logout'));
        $this->post(route('login.attempt'), ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));
        $this->post(route('two-factor.verify'), ['code' => $recovery[0]])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_admin_can_disable_two_factor_with_password_and_valid_code(): void
    {
        $admin = $this->makeUser('super_admin');
        $totp = app(TotpService::class);
        $this->actingAs($admin)->post(route('admin.security.start'));
        $admin->refresh();
        $code = $totp->currentCode($admin->two_factor_secret);
        $this->actingAs($admin)->post(route('admin.security.confirm'), ['code' => $code]);
        $admin->refresh();
        $this->assertTrue($admin->two_factor_enabled);

        $this->actingAs($admin)->post(route('admin.security.disable'), ['password' => 'wrong-password', 'code' => $code])->assertSessionHasErrors('password');
        $this->actingAs($admin)->post(route('admin.security.disable'), ['password' => 'password', 'code' => '123456'])->assertSessionHasErrors('code');
        $this->assertTrue($admin->fresh()->two_factor_enabled);

        // Enrollment consumed the current timestep, so use the next code for disable.
        $nextCode = $totp->currentCode($admin->fresh()->two_factor_secret, time() + 30);
        $this->actingAs($admin)->post(route('admin.security.disable'), ['password' => 'password', 'code' => $nextCode])->assertSessionHasNoErrors();
        $admin->refresh();
        $this->assertFalse($admin->two_factor_enabled);
        $this->assertNull($admin->two_factor_secret);
        $this->assertNull($admin->two_factor_confirmed_at);
        $this->assertNull($admin->two_factor_recovery_codes);
    }

    public function test_totp_service_generates_and_verifies_rfc_codes(): void
    {
        $totp = app(TotpService::class);
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'; // base32 of "12345678901234567890"
        // RFC 6238 test vector for SHA1 at T=59s (6 digits): 287082.
        $this->assertSame('287082', $totp->currentCode($secret, 59));
        $this->assertNotNull($totp->verify($secret, $totp->currentCode($secret)));
        $this->assertNull($totp->verify($secret, '000000'));
    }
}
