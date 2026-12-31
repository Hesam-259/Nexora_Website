<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\License;
use App\Models\Order;
use App\Models\ProductPlan;
use App\Models\ProductVariant;
use App\Models\ProductVersion;
use App\Models\User;
use App\Services\CartService;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\RefundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CartDownloadIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['nexora.shipping.flat_rate' => 0, 'nexora.shipping.free_shipping_enabled' => true]);
    }

    private function checkout(User $user, array $payload = []): Order
    {
        $this->actingAs($user)->post(route('checkout.store'), array_merge([
            'billing_name' => 'خریدار آزمایشی',
            'billing_phone' => '09120000000',
            'billing_email' => $user->email,
            'recipient_name' => 'گیرنده',
            'shipping_phone' => '09120000000',
            'city' => 'یزد',
            'address' => 'نشانی آزمایشی',
        ], $payload))->assertRedirect();

        return Order::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    private function version($product, array $attributes = []): ProductVersion
    {
        Storage::disk('local')->put('releases/demo.zip', 'zip-binary-content');

        return $product->versions()->create(array_merge([
            'version' => '1.0.0',
            'channel' => 'stable',
            'file_path' => 'releases/demo.zip',
            'file_name' => 'demo.zip',
            'file_size' => 17,
            'is_latest' => true,
            'released_at' => now(),
        ], $attributes));
    }

    public function test_guest_merge_caps_quantity_to_available_stock_and_reports_adjustment(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 100000, 'type' => 'hardware', 'track_stock' => true, 'stock_quantity' => 3]);
        session(['cart_session' => 'guest-stock-session']);
        $guest = Cart::create(['session_id' => 'guest-stock-session']);
        $guest->items()->create([
            'product_id' => $product->id, 'quantity' => 5, 'unit_price' => 100000,
        ]);
        $this->actingAs($user);
        $service = app(CartService::class);
        $service->mergeOnLogin($user->id);

        $cart = $service->current();
        $this->assertSame(1, $cart->items()->count());
        $this->assertSame(3, (int) $cart->items()->firstOrFail()->quantity);
        $this->assertNotEmpty(session('cart_merge_notices'));
    }

    public function test_guest_merge_handles_variant_stock_separately_and_skips_unavailable_items_with_notice(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 100000, 'type' => 'hardware', 'track_stock' => true, 'stock_quantity' => 100]);
        $variantA = ProductVariant::create(['product_id' => $product->id, 'name' => 'الف', 'price' => null, 'stock_quantity' => 1, 'is_active' => true]);
        $variantB = ProductVariant::create(['product_id' => $product->id, 'name' => 'ب', 'price' => null, 'stock_quantity' => 10, 'is_active' => true]);
        $inactive = $this->makeProduct(['name' => 'غیرفعال', 'price' => 100000, 'is_active' => false]);

        session(['cart_session' => 'guest-variant-session']);
        $guest = Cart::create(['session_id' => 'guest-variant-session']);
        $guest->items()->create(['product_id' => $product->id, 'variant_id' => $variantA->id, 'quantity' => 5, 'unit_price' => 100000]);
        $guest->items()->create(['product_id' => $product->id, 'variant_id' => $variantB->id, 'quantity' => 4, 'unit_price' => 100000]);
        $guest->items()->create(['product_id' => $inactive->id, 'quantity' => 1, 'unit_price' => 100000]);
        $this->actingAs($user);
        $service = app(CartService::class);
        $service->mergeOnLogin($user->id);

        $cart = $service->current();
        $this->assertSame(2, $cart->items()->count());
        $this->assertSame(1, (int) $cart->items()->where('variant_id', $variantA->id)->firstOrFail()->quantity);
        $this->assertSame(4, (int) $cart->items()->where('variant_id', $variantB->id)->firstOrFail()->quantity);
        $this->assertDatabaseHas('cart_items', ['cart_id' => $cart->id, 'product_id' => $product->id]);
        $this->assertDatabaseMissing('cart_items', ['product_id' => $inactive->id]);
        $notices = session('cart_merge_notices');
        $this->assertNotEmpty($notices);
        $this->assertStringContainsString('موجودی', implode(' ', (array) $notices));
    }

    public function test_cart_summary_reports_quantity_above_stock_and_blocks_checkout_until_corrected(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 200000, 'type' => 'hardware', 'track_stock' => true, 'stock_quantity' => 3]);
        $this->actingAs($user);
        $service = app(CartService::class);
        $this->assertTrue($service->add($product, null, null, 3)['ok']);
        $item = $service->current()->items()->firstOrFail();
        $product->update(['stock_quantity' => 1]);

        $summary = $service->summary();
        $this->assertCount(1, $summary['issues']);
        $this->assertSame(0, $summary['subtotal']);
        $this->assertTrue((bool) $summary['items']->first()->unavailable);
        $this->assertStringContainsString('موجودی', $summary['issues'][0]['reason']);

        $this->actingAs($user)->get(route('cart.index'))->assertOk()->assertSee('موجودی');
        $this->actingAs($user)->post(route('checkout.store'), [
            'billing_name' => 'خریدار', 'billing_phone' => '09120000000',
        ])->assertSessionHas('error');
        $this->assertSame(0, Order::count());

        $result = $service->updateQuantity($item->id, 1);
        $this->assertTrue($result['ok']);
        $summary = $service->summary();
        $this->assertCount(0, $summary['issues']);
        $this->assertSame(200000, $summary['subtotal']);
    }

    public function test_cart_rejects_invalid_plan_variant_and_product_relationships(): void
    {
        $user = $this->makeUser();
        $productA = $this->makeProduct(['name' => 'الف', 'price' => 100000]);
        $productB = $this->makeProduct(['name' => 'ب', 'price' => 100000]);
        $planB = ProductPlan::create(['product_id' => $productB->id, 'name' => 'طرح ب', 'price_type' => 'one_time', 'price' => 200000, 'is_active' => true]);
        $planInactive = ProductPlan::create(['product_id' => $productA->id, 'name' => 'غیرفعال', 'price_type' => 'one_time', 'price' => 200000, 'is_active' => false]);
        $variantB = ProductVariant::create(['product_id' => $productB->id, 'name' => 'ب', 'stock_quantity' => 5, 'is_active' => true]);
        $variantInactive = ProductVariant::create(['product_id' => $productA->id, 'name' => 'غیرفعال', 'stock_quantity' => 5, 'is_active' => false]);
        $unpublished = $this->makeProduct(['name' => 'پیش‌نویس', 'price' => 100000, 'status' => 'draft']);
        $serviceProduct = $this->makeProduct(['name' => 'خدمت', 'price' => 100000, 'type' => 'service', 'price_type' => 'one_time']);

        $this->actingAs($user);
        foreach ([
            [$productA, $planB->id, null, 'طرح متعلق به محصول دیگر'],
            [$productA, $planInactive->id, null, 'طرح غیرفعال'],
            [$productA, null, $variantB->id, 'تنوع متعلق به محصول دیگر'],
            [$productA, null, $variantInactive->id, 'تنوع غیرفعال'],
            [$unpublished, null, null, 'محصول منتشرنشده'],
            [$serviceProduct, null, null, 'محصول غیرقابل خرید'],
        ] as [$target, $planId, $variantId, $label]) {
            $response = $this->postJson(route('cart.add', $target), array_filter([
                'plan_id' => $planId, 'variant_id' => $variantId, 'quantity' => 1,
            ], fn ($v) => $v !== null));
            $response->assertJson(['ok' => false]);
        }
        $this->assertSame(0, app(CartService::class)->current()->items()->count());
    }

    public function test_idempotency_key_reuse_with_different_request_after_cart_cleared_is_rejected(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 300000]);
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1])->assertRedirect();
        $payload = ['billing_name' => 'خریدار', 'billing_phone' => '09120000000', 'idempotency_key' => 'IDEM-REQ-1'];
        $this->actingAs($user)->post(route('checkout.store'), $payload)->assertRedirect();
        $order = Order::where('user_id', $user->id)->firstOrFail();

        // Same key and same request after the cart was cleared returns the original order.
        $this->actingAs($user)->post(route('checkout.store'), $payload)->assertRedirect(route('checkout.thanks', $order));

        // Same key with different checkout fields is rejected even though the cart is empty.
        $response = $this->actingAs($user)->post(route('checkout.store'), array_merge($payload, ['billing_name' => 'نام دیگر']));
        $response->assertSessionHas('error');
        $this->assertSame(1, Order::where('user_id', $user->id)->count());
        $this->assertSame($order->id, Order::where('user_id', $user->id)->firstOrFail()->id);
    }

    public function test_inventory_commit_and_release_are_idempotent(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 100000, 'type' => 'hardware', 'track_stock' => true, 'stock_quantity' => 5]);
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 2])->assertRedirect();
        $order = $this->checkout($user);
        app(OrderService::class)->markPaid($order, 'bank_transfer', 'REF-INV-IDEM');
        $inventory = app(InventoryService::class);

        $inventory->commitOrder($order->fresh());
        $inventory->commitOrder($order->fresh());
        $inventory->releaseOrder($order->fresh());
        $inventory->releaseOrderByOrderId($order->id);

        $this->assertSame(3, (int) $product->fresh()->stock_quantity);
        $this->assertSame('committed', InventoryReservation::where('order_id', $order->id)->firstOrFail()->status);
        $this->assertSame(1, InventoryMovement::where('reference', $order->order_number)->where('type', 'out')->count());
    }

    public function test_shipment_requires_paid_order_and_uses_state_machine_for_status(): void
    {
        $admin = $this->makeUser('super_admin');
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 200000, 'type' => 'hardware', 'track_stock' => false]);
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1])->assertRedirect();
        $order = $this->checkout($user);

        $this->actingAs($admin)->post(route('admin.orders.shipments.store', $order), ['status' => 'shipped'])
            ->assertSessionHas('error');
        $this->assertSame(0, $order->shipments()->count());
        $this->assertSame('pending_confirmation', $order->fresh()->status);

        app(OrderService::class)->markPaid($order, 'bank_transfer', 'REF-SHIP');
        $this->assertSame('processing', $order->fresh()->status);
        $this->actingAs($admin)->post(route('admin.orders.shipments.store', $order), ['status' => 'shipped'])
            ->assertSessionHas('success');
        $this->assertSame('shipped', $order->fresh()->status);
        $this->assertSame(1, $order->shipments()->count());

        // Illegal generic transition is rejected.
        $this->actingAs($admin)->put(route('admin.orders.status', $order), ['status' => 'pending_confirmation'])
            ->assertSessionHas('error');
        $this->assertSame('shipped', $order->fresh()->status);

        try {
            app(OrderService::class)->cancel($order->fresh());
            $this->fail('Expected paid order cancellation to be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('بازپرداخت', $e->getMessage());
        }
    }

    public function test_download_entitlement_matches_listing_and_refund_revokes_it(): void
    {
        Storage::fake('local');
        $admin = $this->makeUser('super_admin');
        $user = $this->makeUser();
        $product = $this->makeProduct(['name' => 'محصول دانلود ویژه', 'price' => 300000, 'type' => 'software']);
        $version = $this->version($product);
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1])->assertRedirect();
        $order = $this->checkout($user);
        app(OrderService::class)->markPaid($order, 'bank_transfer', 'REF-DL');
        $item = $order->items()->firstOrFail();
        $this->assertTrue((bool) $item->download_access);

        $this->actingAs($user)->get(route('dashboard.downloads'))->assertOk()->assertSee('محصول دانلود ویژه');
        $this->actingAs($user)->get(route('dashboard.downloads.download', $version))->assertOk();
        $this->assertSame(1, (int) $version->fresh()->downloads_count);

        app(RefundService::class)->completeRefund($order->fresh(), 300000, 'RF-DL', $admin->id);
        $this->assertFalse((bool) $item->fresh()->download_access);
        $this->actingAs($user)->get(route('dashboard.downloads.download', $version))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard.downloads'))->assertOk()->assertDontSee('محصول دانلود ویژه');
    }

    public function test_physical_product_and_invalid_license_do_not_grant_downloads(): void
    {
        Storage::fake('local');
        $user = $this->makeUser();
        $physical = $this->makeProduct(['name' => 'سخت‌افزار بدون دانلود', 'price' => 200000, 'type' => 'hardware', 'track_stock' => false]);
        $physicalVersion = $this->version($physical, ['version' => '1.0.0']);
        $this->actingAs($user)->post(route('cart.add', $physical), ['quantity' => 1])->assertRedirect();
        $physicalOrder = $this->checkout($user);
        app(OrderService::class)->markPaid($physicalOrder, 'bank_transfer', 'REF-PHYS');
        $this->assertFalse((bool) $physicalOrder->items()->firstOrFail()->download_access);
        $this->actingAs($user)->get(route('dashboard.downloads.download', $physicalVersion))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard.downloads'))->assertOk()->assertDontSee('سخت‌افزار بدون دانلود');

        // Paid digital product whose license has expired must not be downloadable even though
        // the order item still carries the historical download_access flag.
        $digital = $this->makeProduct(['name' => 'نرم‌افزار منقضی', 'price' => 300000, 'type' => 'software']);
        $digitalVersion = $this->version($digital, ['version' => '1.0.0']);
        $this->actingAs($user)->post(route('cart.add', $digital), ['quantity' => 1])->assertRedirect();
        $digitalOrder = $this->checkout($user);
        app(OrderService::class)->markPaid($digitalOrder, 'bank_transfer', 'REF-EXP');
        $item = $digitalOrder->items()->firstOrFail();
        License::where('order_item_id', $item->id)->update(['expires_at' => now()->subDay()]);
        $this->assertTrue((bool) $item->fresh()->download_access);

        $this->actingAs($user)->get(route('dashboard.downloads.download', $digitalVersion))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard.downloads'))->assertOk()->assertDontSee('نرم‌افزار منقضی');
    }

    public function test_deprecated_and_unsafe_release_versions_are_rejected(): void
    {
        Storage::fake('local');
        $user = $this->makeUser();
        $product = $this->makeProduct(['name' => 'محصول نسخه', 'price' => 300000, 'type' => 'software']);
        License::create([
            'product_id' => $product->id, 'user_id' => $user->id,
            'license_key' => 'NXR-DEPRECATED-0001', 'status' => 'active', 'type' => 'lifetime', 'max_activations' => 2,
        ]);
        $deprecated = $this->version($product, ['version' => '0.9.0', 'is_deprecated' => true]);
        $traversal = $this->version($product, ['version' => '0.8.0', 'file_path' => '../secret.zip']);

        $this->actingAs($user)->get(route('dashboard.downloads.download', $deprecated))->assertNotFound();
        $this->actingAs($user)->get(route('dashboard.downloads'))->assertOk()->assertDontSee('0.9.0');
        $this->actingAs($user)->get(route('dashboard.downloads.download', $traversal))->assertNotFound();
    }

    public function test_download_filename_is_sanitized(): void
    {
        Storage::fake('local');
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 300000, 'type' => 'software']);
        License::create([
            'product_id' => $product->id, 'user_id' => $user->id,
            'license_key' => 'NXR-SAFE-NAME-0001', 'status' => 'active', 'type' => 'lifetime', 'max_activations' => 2,
        ]);
        $version = $this->version($product, ['file_name' => "bad\r\n\"name\".zip"]);

        $response = $this->actingAs($user)->get(route('dashboard.downloads.download', $version));
        $response->assertOk();
        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringNotContainsString("\r", $disposition);
        $this->assertStringNotContainsString("\n", $disposition);
        $this->assertStringNotContainsString('"name"', $disposition);
    }
}
