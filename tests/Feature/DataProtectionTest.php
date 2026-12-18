<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\License;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductVersion;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\MediaService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DataProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function placePaidOrder(User $user, Product $product, int $qty = 1): Order
    {
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => $qty])->assertRedirect();
        $this->actingAs($user)->post(route('checkout.store'), [
            'billing_name' => $user->name, 'billing_phone' => '09120000000', 'billing_email' => $user->email,
        ])->assertRedirect();
        $order = Order::where('user_id', $user->id)->latest('id')->firstOrFail();
        app(OrderService::class)->markPaid($order, 'bank_transfer', 'REF-'.$order->id);

        return $order->fresh();
    }

    public function test_deleting_a_product_preserves_licenses_orders_and_can_be_restored(): void
    {
        $admin = $this->makeUser('super_admin');
        $customer = $this->makeUser();
        $product = $this->makeProduct(['name' => 'محصول خریداری‌شده']);
        $order = $this->placePaidOrder($customer, $product);
        $license = License::where('user_id', $customer->id)->firstOrFail();

        $this->actingAs($admin)->delete("/admin/products/{$product->id}")->assertRedirect();

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseHas('licenses', ['id' => $license->id, 'product_id' => $product->id, 'status' => 'active']);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_id' => $product->id]);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'verified']);
        // Customer can still see historical order and license data.
        $this->actingAs($customer)->get(route('dashboard.orders.show', $order))->assertOk();
        $this->actingAs($customer)->get(route('dashboard.licenses'))->assertOk();

        $this->actingAs($admin)->post("/admin/products/{$product->id}/restore")->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'status' => 'draft', 'deleted_at' => null]);
    }

    public function test_deleting_a_user_soft_deletes_and_preserves_financial_and_license_history(): void
    {
        $admin = $this->makeUser('super_admin');
        $customer = $this->makeUser();
        $product = $this->makeProduct();
        $order = $this->placePaidOrder($customer, $product);
        $license = License::where('user_id', $customer->id)->firstOrFail();

        $this->actingAs($admin)->delete("/admin/users/{$customer->id}")->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $customer->id]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'user_id' => $customer->id]);
        $this->assertDatabaseHas('invoices', ['order_id' => $order->id, 'user_id' => $customer->id]);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'verified']);
        $this->assertDatabaseHas('licenses', ['id' => $license->id, 'user_id' => $customer->id]);
        $deleted = User::withTrashed()->findOrFail($customer->id);
        $this->assertNotNull($deleted->anonymized_at);
        $this->assertStringNotContainsString($customer->email, $deleted->email);
    }

    public function test_future_scheduled_pages_and_products_are_not_public_but_admin_preview_works(): void
    {
        $admin = $this->makeUser('super_admin');
        $page = Page::create([
            'title' => 'صفحه زمان‌بندی‌شده', 'slug' => 'future-page', 'status' => 'published',
            'published_at' => now()->addDay(), 'template' => 'default',
        ]);
        $draft = Page::create(['title' => 'پیش‌نویس', 'slug' => 'draft-page', 'status' => 'draft', 'template' => 'default']);
        $product = $this->makeProduct(['slug' => 'future-product', 'status' => 'published', 'is_active' => true, 'published_at' => now()->addDay()]);

        $this->get('/p/future-page')->assertNotFound();
        $this->get('/p/draft-page')->assertNotFound();
        $this->get('/products/future-product')->assertNotFound();

        $this->actingAs($admin)->get(route('admin.pages.preview', $page))->assertOk();
    }

    public function test_unsafe_svg_and_unsupported_release_uploads_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $file = UploadedFile::fake()->createWithContent('evil.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        app(MediaService::class)->storeUpload($file, 'image');
    }

    public function test_release_upload_rejects_disallowed_extension_and_accepts_checksum_for_zip(): void
    {
        Storage::fake('local');
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['slug' => 'release-product']);

        $bad = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');
        $this->actingAs($admin)->post("/admin/products/{$product->id}/versions", [
            'version' => '1.0.0', 'channel' => 'stable', 'file' => $bad,
        ])->assertSessionHasErrors('file');
        $this->assertSame(0, ProductVersion::where('product_id', $product->id)->count());

        $good = UploadedFile::fake()->createWithContent('app.zip', 'PK fake zip content');
        $this->actingAs($admin)->post("/admin/products/{$product->id}/versions", [
            'version' => '1.0.0', 'channel' => 'stable', 'file' => $good, 'is_latest' => 1,
        ])->assertSessionHasNoErrors();
        $version = ProductVersion::where('product_id', $product->id)->firstOrFail();
        $this->assertSame(hash('sha256', 'PK fake zip content'), $version->checksum_sha256);
        $this->assertStringStartsWith('releases/'.$product->id.'/', $version->file_path);
    }

    public function test_audit_log_does_not_store_full_license_key(): void
    {
        $admin = $this->makeUser('super_admin');
        $customer = $this->makeUser();
        $product = $this->makeProduct();

        $this->actingAs($admin)->post('/admin/licenses', [
            'product_id' => $product->id, 'user_id' => $customer->id, 'type' => 'lifetime', 'max_activations' => 1,
        ])->assertRedirect();

        $license = License::latest('id')->firstOrFail();
        $this->assertStringStartsWith('NXR-', $license->license_key);
        $this->assertNotSame($license->license_key, $license->getRawOriginal('license_key'));
        foreach (AuditLog::all() as $log) {
            $this->assertStringNotContainsString($license->license_key, (string) $log->description);
        }
    }

    public function test_public_tracking_does_not_expose_private_service_request_details(): void
    {
        $this->post('/on-site-service', [
            'organization_type' => 'school', 'name' => 'نام بسیار محرمانه', 'phone' => '09129998877',
            'city' => 'یزد', 'services' => ['installation'], 'preferred_contact' => 'phone',
        ])->assertRedirect();
        $request = ServiceRequest::firstOrFail();
        $this->assertGreaterThanOrEqual(12, strlen(explode('-', $request->tracking_code)[2] ?? ''));

        $this->post(route('track.lookup'), ['code' => $request->tracking_code])
            ->assertOk()
            ->assertDontSee('نام بسیار محرمانه')
            ->assertDontSee('09129998877');
    }
}
