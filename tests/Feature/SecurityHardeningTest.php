<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\License;
use App\Services\LicenseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_password_change_revokes_other_sessions_and_api_tokens(): void
    {
        $user = $this->makeUser();
        DB::table('sessions')->insert([
            'id' => 'other-session-id', 'user_id' => $user->id, 'payload' => 'x', 'last_activity' => time(),
        ]);
        $token = ApiToken::create([
            'user_id' => $user->id, 'name' => 'test', 'token_hash' => hash('sha256', Str::random(40)),
            'abilities' => ['licenses.validate'], 'expires_at' => now()->addDay(),
        ]);

        $this->actingAs($user)->put(route('dashboard.password.update'), [
            'current_password' => 'password',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'other-session-id']);
        $this->assertNotNull($token->fresh()->revoked_at);
        $this->assertTrue(password_verify('NewPassword123!', $user->fresh()->password));
    }

    public function test_legacy_plaintext_license_is_validated_then_encrypted_by_command(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct();
        $plain = 'NXR-LEGACY-TEST-0001';
        DB::table('licenses')->insert([
            'product_id' => $product->id, 'user_id' => $user->id, 'license_key' => $plain,
            'license_key_hash' => null, 'status' => 'active', 'type' => 'lifetime', 'max_activations' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $license = License::firstOrFail();

        $service = app(LicenseService::class);
        $this->assertTrue($service->validate($plain)['valid']);

        $this->artisan('nexora:encrypt-licenses')->assertSuccessful();
        $raw = DB::table('licenses')->where('id', $license->id)->first();
        $this->assertStringStartsWith('enc:', (string) $raw->license_key);
        $this->assertSame(License::hashKey($plain), $raw->license_key_hash);
        $this->assertSame($plain, $license->fresh()->license_key);
        $this->assertTrue($service->validate($plain)['valid']);

        // Running again is safe and changes nothing.
        $this->artisan('nexora:encrypt-licenses')->expectsOutputToContain('encrypted: 0')->assertSuccessful();
        $this->assertSame(License::hashKey($plain), DB::table('licenses')->where('id', $license->id)->value('license_key_hash'));
    }

    public function test_dry_run_does_not_modify_license_rows(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct();
        DB::table('licenses')->insert([
            'product_id' => $product->id, 'user_id' => $user->id, 'license_key' => 'NXR-DRY-RUN-0001',
            'license_key_hash' => null, 'status' => 'active', 'type' => 'lifetime', 'max_activations' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->artisan('nexora:encrypt-licenses --dry-run')->expectsOutputToContain('No changes were made')->assertSuccessful();
        $this->assertSame('NXR-DRY-RUN-0001', DB::table('licenses')->value('license_key'));
    }
}
