<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\ProductVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DownloadSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    private function makeVersion($product): ProductVersion
    {
        Storage::disk('local')->put('releases/demo.zip', 'zip-binary-content');

        return $product->versions()->create([
            'version' => '1.0.0',
            'channel' => 'stable',
            'file_path' => 'releases/demo.zip',
            'file_name' => 'demo.zip',
            'file_size' => 17,
            'is_latest' => true,
            'released_at' => now(),
        ]);
    }

    public function test_guest_is_redirected_to_login_from_download(): void
    {
        $product = $this->makeProduct();
        $version = $this->makeVersion($product);

        $this->get(route('dashboard.downloads.download', $version))->assertRedirect('/login');
    }

    public function test_customer_without_license_gets_403_on_download(): void
    {
        $product = $this->makeProduct(['price' => 500000]);
        $version = $this->makeVersion($product);
        $customer = $this->makeUser();

        $this->actingAs($customer)->get(route('dashboard.downloads.download', $version))->assertForbidden();
        $this->assertSame(0, $version->fresh()->downloads_count);
    }

    public function test_customer_with_active_license_can_download_release_file(): void
    {
        $product = $this->makeProduct(['price' => 500000]);
        $version = $this->makeVersion($product);
        $customer = $this->makeUser();
        $other = $this->makeUser();
        License::create([
            'product_id' => $product->id, 'user_id' => $customer->id,
            'license_key' => 'NXR-DOWN-LOAD-0001', 'status' => 'active', 'type' => 'lifetime', 'max_activations' => 2,
        ]);

        $response = $this->actingAs($customer)->get(route('dashboard.downloads.download', $version));
        $response->assertOk();
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
        $this->assertSame(1, $version->fresh()->downloads_count);

        // A different customer still cannot download this paid product.
        $this->actingAs($other)->get(route('dashboard.downloads.download', $version))->assertForbidden();
    }

    public function test_expired_or_revoked_license_cannot_download(): void
    {
        $product = $this->makeProduct(['price' => 500000]);
        $version = $this->makeVersion($product);
        $customer = $this->makeUser();
        License::create([
            'product_id' => $product->id, 'user_id' => $customer->id,
            'license_key' => 'NXR-EXPIRED-KEY-0001', 'status' => 'active', 'type' => 'subscription',
            'expires_at' => now()->subDay(), 'max_activations' => 2,
        ]);

        $this->actingAs($customer)->get(route('dashboard.downloads.download', $version))->assertForbidden();
    }

    public function test_free_product_release_is_downloadable_by_any_customer(): void
    {
        $product = $this->makeProduct(['price_type' => 'free', 'price' => 0]);
        $version = $this->makeVersion($product);
        $customer = $this->makeUser();

        $this->actingAs($customer)->get(route('dashboard.downloads.download', $version))->assertOk();
    }
}
