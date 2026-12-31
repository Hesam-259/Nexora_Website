<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Discount;
use App\Models\DiscountReservation;
use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\License;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\Subscription;
use App\Services\InventoryService;
use App\Services\LicenseService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryAndRefundTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['nexora.shipping.flat_rate' => 25000, 'nexora.shipping.free_shipping_enabled' => false]);
    }

    private function checkoutPayload(array $extra = []): array
    {
        return array_merge([
            'billing_name' => 'خریدار', 'billing_phone' => '09120000000',
            'recipient_name' => 'گیرنده', 'shipping_phone' => '09120000000',
            'city' => 'یزد', 'address' => 'نشانی آزمایشی',
        ], $extra);
    }

    private function checkoutPhysical($user, Product $product, int $qty, array $extra = [])
    {
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => $qty])->assertRedirect();

        return $this->actingAs($user)->post(route('checkout.store'), $this->checkoutPayload($extra));
    }

    public function test_variant_stock_is_reserved_and_committed_instead_of_parent_stock(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct([
            'type' => 'hardware', 'track_stock' => true, 'stock_quantity' => 5, 'price' => 1000000,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id, 'name' => 'مشکی', 'sku' => 'HW-BLK', 'stock_quantity' => 2, 'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('cart.add', $product), ['variant_id' => $variant->id, 'quantity' => 2])->assertRedirect();
        $this->actingAs($user)->post(route('checkout.store'), $this->checkoutPayload())->assertRedirect();
        $order = Order::where('user_id', $user->id)->firstOrFail();

        // Reservation created, on-hand stock is unchanged until payment.
        $reservation = InventoryReservation::where('order_id', $order->id)->firstOrFail();
        $this->assertSame($variant->id, $reservation->variant_id);
        $this->assertSame('active', $reservation->status);
        $this->assertSame(2, $variant->fresh()->stock_quantity);
        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame(0, app(InventoryService::class)->available($product->fresh(), $variant->fresh()));
        $this->assertSame(25000, $order->shipping_total);

        app(OrderService::class)->markPaid($order, 'bank_transfer', 'REF-VARIANT');
        $this->assertSame(0, $variant->fresh()->stock_quantity);
        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame('committed', $reservation->fresh()->status);
        $movement = InventoryMovement::where('variant_id', $variant->id)->where('type', 'out')->latest('id')->firstOrFail();
        $this->assertSame(2, $movement->stock_before);
        $this->assertSame(0, $movement->stock_after);
        $this->assertSame(-2, $movement->quantity);
    }

    public function test_overselling_is_prevented_and_unpaid_orders_reserve_available_stock(): void
    {
        $user1 = $this->makeUser();
        $user2 = $this->makeUser();
        $product = $this->makeProduct(['type' => 'hardware', 'track_stock' => true, 'stock_quantity' => 2, 'price' => 500000]);

        // Trying to add more than available is rejected at cart level.
        $this->actingAs($user1)->postJson(route('cart.add', $product), ['quantity' => 5])->assertJson(['ok' => false]);
        $this->assertSame(0, CartItem::count());

        // Checkout validates stock again even if the cart was created earlier.
        $this->actingAs($user1)->post(route('cart.add', $product), ['quantity' => 2])->assertRedirect();
        $product->update(['stock_quantity' => 1]);
        $this->actingAs($user1)->post(route('checkout.store'), $this->checkoutPayload())->assertSessionHas('error');
        $this->assertSame(0, Order::count());

        // A valid order reserves both units; a competing order cannot reserve them.
        $product->update(['stock_quantity' => 2]);
        $this->actingAs($user1)->post(route('checkout.store'), $this->checkoutPayload())->assertRedirect();
        $order1 = Order::where('user_id', $user1->id)->firstOrFail();
        $this->assertSame(0, app(InventoryService::class)->available($product->fresh(), null));

        $this->actingAs($user2)->postJson(route('cart.add', $product), ['quantity' => 1])->assertJson(['ok' => false]);

        // Cancelling the unpaid order releases the reservation and stock becomes available again.
        $admin = $this->makeUser('super_admin');
        $this->actingAs($admin)->put(route('admin.orders.status', $order1), ['status' => 'cancelled'])->assertRedirect();
        $this->assertSame('cancelled', $order1->fresh()->status);
        $this->assertSame('released', InventoryReservation::where('order_id', $order1->id)->firstOrFail()->status);
        $this->assertSame(2, app(InventoryService::class)->available($product->fresh(), null));

        $this->assertSame(0, $product->fresh()->stock_quantity - 2);
    }

    public function test_invalid_order_status_transitions_and_cancelling_paid_orders_are_blocked(): void
    {
        $admin = $this->makeUser('super_admin');
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 200000]);
        $this->checkoutPhysical($user, $product, 1);
        $order = Order::where('user_id', $user->id)->firstOrFail();

        // Cannot jump from pending_confirmation directly to completed.
        $this->actingAs($admin)->put(route('admin.orders.status', $order), ['status' => 'completed'])->assertSessionHas('error');
        $this->assertSame('pending_confirmation', $order->fresh()->status);

        // A paid order cannot be cancelled generically; use the refund workflow.
        app(OrderService::class)->markPaid($order, 'bank_transfer', 'REF-PAID');
        $this->expectException(\RuntimeException::class);
        app(OrderService::class)->cancel($order->fresh());
    }

    public function test_variant_adjustment_movement_records_actual_before_and_after_values(): void
    {
        $product = $this->makeProduct(['type' => 'hardware', 'track_stock' => true, 'stock_quantity' => 10]);
        $variant = ProductVariant::create(['product_id' => $product->id, 'name' => 'نسخه A', 'stock_quantity' => 10, 'is_active' => true]);
        $service = app(InventoryService::class);

        $r1 = $service->adjust($product->fresh(), $variant->fresh(), 'out', 3, 'خروج آزمایشی');
        $this->assertSame(['before' => 10, 'after' => 7, 'delta' => -3], $r1);
        $m1 = InventoryMovement::where('variant_id', $variant->id)->latest('id')->firstOrFail();
        $this->assertSame(10, $m1->stock_before);
        $this->assertSame(7, $m1->stock_after);
        $this->assertSame(-3, $m1->quantity);

        $r2 = $service->adjust($product->fresh(), $variant->fresh(), 'adjustment', 4, 'شمارش انبار');
        $this->assertSame(['before' => 7, 'after' => 4, 'delta' => -3], $r2);
        $m2 = InventoryMovement::where('variant_id', $variant->id)->latest('id')->firstOrFail();
        $this->assertSame(7, $m2->stock_before);
        $this->assertSame(4, $m2->stock_after);

        $this->expectException(\RuntimeException::class);
        $service->adjust($product->fresh(), $variant->fresh(), 'out', 99, 'خروج بیش از موجودی');
    }

    public function test_purchased_software_quantity_matches_issued_licenses(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['type' => 'software', 'price' => 300000]);
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 3])->assertRedirect();
        $this->actingAs($user)->post(route('checkout.store'), [
            'billing_name' => 'خریدار', 'billing_phone' => '09120000000', 'billing_email' => $user->email,
        ])->assertRedirect();
        $order = Order::where('user_id', $user->id)->firstOrFail();

        app(OrderService::class)->markPaid($order, 'bank_transfer', 'REF-QTY');
        $this->assertSame(3, License::where('user_id', $user->id)->count());
        $this->assertSame(3, License::where('order_item_id', $order->items()->first()->id)->count());
    }

    public function test_discount_usage_is_reserved_not_consumed_until_paid_and_released_on_cancel(): void
    {
        $user1 = $this->makeUser();
        $user2 = $this->makeUser();
        $product = $this->makeProduct(['price' => 1000000]);
        $discount = Discount::create([
            'code' => 'ONCE', 'type' => 'fixed', 'value' => 100000, 'is_active' => true,
            'starts_at' => now()->subDay(), 'expires_at' => now()->addDay(), 'max_uses' => 1,
        ]);

        $this->actingAs($user1)->post(route('cart.add', $product), ['quantity' => 1]);
        $this->actingAs($user1)->post(route('cart.discount'), ['code' => 'ONCE'])->assertRedirect();
        $this->actingAs($user1)->post(route('checkout.store'), [
            'billing_name' => 'خریدار ۱', 'billing_phone' => '09120000000',
        ])->assertRedirect();
        $order1 = Order::where('user_id', $user1->id)->firstOrFail();
        $this->assertSame(0, $discount->fresh()->used_count);
        $this->assertSame('reserved', DiscountReservation::where('order_id', $order1->id)->firstOrFail()->status);

        // Second customer cannot exceed max_uses while the first order holds the reservation.
        $this->actingAs($user2)->post(route('cart.add', $product), ['quantity' => 1]);
        $this->actingAs($user2)->post(route('cart.discount'), ['code' => 'ONCE']);
        $this->actingAs($user2)->post(route('checkout.store'), [
            'billing_name' => 'خریدار ۲', 'billing_phone' => '09120000000',
        ])->assertSessionHas('error');
        $this->assertSame(0, Order::where('user_id', $user2->id)->count());

        // Cancel first order: reservation released; second customer can now use the code.
        $admin = $this->makeUser('super_admin');
        $this->actingAs($admin)->put(route('admin.orders.status', $order1), ['status' => 'cancelled'])->assertRedirect();
        $this->assertSame('released', DiscountReservation::where('order_id', $order1->id)->firstOrFail()->status);

        $this->actingAs($user2)->post(route('cart.discount'), ['code' => 'ONCE']);
        $this->actingAs($user2)->post(route('checkout.store'), [
            'billing_name' => 'خریدار ۲', 'billing_phone' => '09120000000',
        ])->assertRedirect();
        $order2 = Order::where('user_id', $user2->id)->firstOrFail();
        $this->assertSame(900000, $order2->total);
        app(OrderService::class)->markPaid($order2, 'bank_transfer', 'REF-DISC');
        $this->assertSame(1, $discount->fresh()->used_count);
        $this->assertSame('consumed', DiscountReservation::where('order_id', $order2->id)->firstOrFail()->status);
    }

    public function test_refund_requires_confirmed_record_and_revokes_digital_entitlements(): void
    {
        $admin = $this->makeUser('super_admin');
        $customer = $this->makeUser();
        $product = $this->makeProduct(['price' => 400000, 'type' => 'software']);
        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 1]);
        $this->actingAs($customer)->post(route('checkout.store'), [
            'billing_name' => 'خریدار', 'billing_phone' => '09120000000', 'billing_email' => $customer->email,
        ])->assertRedirect();
        $order = Order::where('user_id', $customer->id)->firstOrFail();
        app(OrderService::class)->markPaid($order, 'bank_transfer', 'REF-REFUND');
        $license = License::where('user_id', $customer->id)->firstOrFail();
        $this->assertSame('active', $license->status);

        $this->actingAs($customer)->post(route('dashboard.orders.return', $order), ['reason' => 'مشکل در نصب و عدم نیاز به محصول'])->assertRedirect();
        $return = $order->returnRequests()->firstOrFail();

        // Direct requested -> refunded is not allowed; the return must pass its review states.
        $this->actingAs($admin)->put(route('admin.returns.update', $return), [
            'status' => 'refunded', 'refund_amount' => 400000, 'refund_reference' => 'BANK-REFUND-1',
        ])->assertSessionHas('error');
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(0, Refund::count());

        foreach (['approved', 'received', 'refund_awaiting'] as $next) {
            $this->actingAs($admin)->put(route('admin.returns.update', $return), ['status' => $next])->assertSessionHasNoErrors();
        }

        // Status-only refund without evidence is rejected.
        $this->actingAs($admin)->put(route('admin.returns.update', $return), ['status' => 'refunded', 'refund_amount' => 400000])->assertSessionHasErrors('refund_reference');
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(0, Refund::count());

        // Confirmed manual refund creates a record, marks order refunded, revokes license.
        $this->actingAs($admin)->put(route('admin.returns.update', $return), [
            'status' => 'refunded', 'refund_amount' => 400000, 'refund_reference' => 'BANK-REFUND-1',
        ])->assertSessionHasNoErrors();

        $refund = Refund::where('order_id', $order->id)->firstOrFail();
        $this->assertSame(400000, $refund->amount);
        $this->assertSame('completed', $refund->status);
        $this->assertSame($admin->id, $refund->confirmed_by);
        $this->assertNotNull($refund->confirmed_at);
        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertSame('refunded', $order->fresh()->status);
        $this->assertSame('revoked', $license->fresh()->status);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'refunded']);
    }

    public function test_subscription_expiry_and_renewal_stay_synchronized_with_license(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['type' => 'software', 'price_type' => 'subscription', 'billing_interval' => 'monthly', 'price' => 500000]);
        $license = License::create([
            'product_id' => $product->id, 'user_id' => $user->id, 'license_key' => 'NXR-SUB-TEST-0001',
            'status' => 'active', 'type' => 'subscription', 'expires_at' => now()->subMinute(), 'max_activations' => 1,
        ]);
        $subscription = Subscription::create([
            'user_id' => $user->id, 'product_id' => $product->id, 'license_id' => $license->id,
            'status' => 'active', 'starts_at' => now()->subMonth(), 'ends_at' => now()->subMinute(), 'price' => 500000, 'billing_interval' => 'monthly',
        ]);

        $this->artisan('nexora:expire')->assertSuccessful();
        $this->assertSame('expired', $subscription->fresh()->status);
        $this->assertSame('expired', $license->fresh()->status);

        $service = app(LicenseService::class);
        $service->renew($license->fresh(), 30);
        $this->assertSame('active', $license->fresh()->status);
        $this->assertSame('active', $subscription->fresh()->status);
        $this->assertTrue($subscription->fresh()->ends_at->equalTo($license->fresh()->expires_at));

        // Admin subscription cancellation syncs the license.
        $admin = $this->makeUser('super_admin');
        $this->actingAs($admin)->put(route('admin.subscriptions.update', $subscription), ['status' => 'cancelled'])->assertRedirect();
        $this->assertSame('revoked', $license->fresh()->status);
    }

    public function test_shipping_must_be_configured_and_digital_bundles_do_not_force_shipping(): void
    {
        config(['nexora.shipping.flat_rate' => null, 'nexora.shipping.free_shipping_enabled' => false]);
        $user = $this->makeUser();
        $hardware = $this->makeProduct(['type' => 'hardware', 'price' => 100000]);
        $this->actingAs($user)->post(route('cart.add', $hardware), ['quantity' => 1]);
        $this->actingAs($user)->post(route('checkout.store'), $this->checkoutPayload())->assertSessionHas('error');
        $this->assertSame(0, Order::count());

        // A bundle is not physical unless explicitly marked.
        $this->actingAs($user)->post(route('cart.add', $hardware), ['quantity' => 1]);
        $this->actingAs($user)->get(route('cart.remove', 1));
        $bundle = $this->makeProduct(['type' => 'bundle', 'price' => 200000]);
        $this->assertFalse($bundle->requires_shipping);
        $bundle->update(['fulfillment_requires_shipping' => true]);
        $this->assertTrue($bundle->fresh()->requires_shipping);
    }
}
