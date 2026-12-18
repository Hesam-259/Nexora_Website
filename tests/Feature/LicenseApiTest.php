<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\License;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseApiTest extends TestCase
{
    use RefreshDatabase;

    private string $token = 'test-plain-secret-token-123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $user = $this->makeUser();
        ApiToken::create([
            'user_id' => $user->id,
            'name' => 'Test machine token',
            'token_hash' => hash('sha256', $this->token),
            'abilities' => ['*'],
        ]);
    }

    private function makeLicense(array $attributes = []): License
    {
        $product = $this->makeProduct(['slug' => 'lic-product-'.uniqid()]);

        return License::create(array_merge([
            'product_id' => $product->id,
            'user_id' => $this->makeUser()->id,
            'license_key' => 'NXR-TEST-'.strtoupper(bin2hex(random_bytes(3))).'-'.strtoupper(bin2hex(random_bytes(2))),
            'status' => 'active',
            'type' => 'lifetime',
            'max_activations' => 1,
        ], $attributes));
    }

    public function test_api_requires_bearer_token(): void
    {
        $this->postJson('/api/v1/licenses/validate', ['license_key' => 'NXR-X'])->assertUnauthorized();
        $this->withToken('wrong-token')->postJson('/api/v1/licenses/validate', ['license_key' => 'NXR-X'])->assertUnauthorized();
    }

    public function test_validate_endpoint_reports_valid_and_invalid_keys(): void
    {
        $license = $this->makeLicense();

        $this->withToken($this->token)->postJson('/api/v1/licenses/validate', ['license_key' => $license->license_key])
            ->assertOk()->assertJson(['valid' => true]);

        $this->withToken($this->token)->postJson('/api/v1/licenses/validate', ['license_key' => 'NXR-NOPE-NOPE-NOPE-NOPE'])
            ->assertOk()->assertJson(['valid' => false, 'reason' => 'not_found']);
    }

    public function test_validate_rejects_wrong_product_and_revoked_or_expired_license(): void
    {
        $license = $this->makeLicense();

        $this->withToken($this->token)->postJson('/api/v1/licenses/validate', [
            'license_key' => $license->license_key, 'product' => 'another-product',
        ])->assertOk()->assertJson(['valid' => false, 'reason' => 'product_mismatch']);

        $license->update(['status' => 'revoked']);
        $this->withToken($this->token)->postJson('/api/v1/licenses/validate', ['license_key' => $license->license_key])
            ->assertOk()->assertJson(['valid' => false]);

        $expired = $this->makeLicense(['expires_at' => now()->subDay()]);
        $this->withToken($this->token)->postJson('/api/v1/licenses/validate', ['license_key' => $expired->license_key])
            ->assertOk()->assertJson(['valid' => false, 'reason' => 'expired']);
    }

    public function test_activation_respects_device_limit_and_can_be_deactivated(): void
    {
        $license = $this->makeLicense(['max_activations' => 1]);

        $this->withToken($this->token)->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key, 'device_id' => 'device-1', 'device_name' => 'Laptop',
        ])->assertOk()->assertJson(['valid' => true, 'activated' => true]);

        // Same device re-activation is idempotent.
        $this->withToken($this->token)->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key, 'device_id' => 'device-1',
        ])->assertOk()->assertJson(['activated' => true]);

        // Second device exceeds the limit.
        $this->withToken($this->token)->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key, 'device_id' => 'device-2',
        ])->assertStatus(422)->assertJson(['valid' => false, 'reason' => 'activation_limit']);

        $this->assertDatabaseHas('license_activations', ['license_id' => $license->id, 'device_id' => 'device-1', 'deactivated_at' => null]);

        // Deactivate then activate another device.
        $this->withToken($this->token)->postJson('/api/v1/licenses/deactivate', [
            'license_key' => $license->license_key, 'device_id' => 'device-1',
        ])->assertOk()->assertJson(['deactivated' => true]);

        $this->withToken($this->token)->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key, 'device_id' => 'device-2',
        ])->assertOk()->assertJson(['activated' => true]);
    }

    public function test_latest_version_endpoint_requires_valid_license_for_product(): void
    {
        $product = $this->makeProduct(['slug' => 'versioned-product']);
        $license = $this->makeLicense(['product_id' => $product->id]);
        $otherLicense = $this->makeLicense();

        $product->versions()->create([
            'version' => '2.1.0', 'channel' => 'stable', 'file_path' => 'releases/demo.zip',
            'file_name' => 'demo.zip', 'file_size' => 1024, 'is_latest' => true, 'released_at' => now(),
        ]);

        $this->withToken($this->token)->getJson('/api/v1/products/versioned-product/latest-version?license_key='.$license->license_key)
            ->assertOk()->assertJson(['ok' => true, 'version' => '2.1.0']);

        $this->withToken($this->token)->getJson('/api/v1/products/versioned-product/latest-version?license_key='.$otherLicense->license_key)
            ->assertForbidden();

        $this->withToken($this->token)->getJson('/api/v1/products/unknown-product/latest-version?license_key='.$license->license_key)
            ->assertNotFound();
    }
}
