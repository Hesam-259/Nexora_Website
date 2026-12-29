<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\CartService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['nexora.shipping.flat_rate' => 0, 'nexora.shipping.free_shipping_enabled' => true]);
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'billing_name' => 'خریدار', 'billing_phone' => '09120000000',
        ], $extra);
    }

    public function test_repeated_checkout_with_same_key_returns_the_same_order(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 300000]);
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1])->assertRedirect();

        $first = $this->actingAs($user)->post(route('checkout.store'), $this->payload(['idempotency_key' => 'IDEM-1']));
        $order = Order::where('user_id', $user->id)->firstOrFail();
        $first->assertRedirect(route('checkout.thanks', $order));

        // Retry after the cart was cleared by the winning request.
        $second = $this->actingAs($user)->post(route('checkout.store'), $this->payload(['idempotency_key' => 'IDEM-1']));
        $second->assertRedirect(route('checkout.thanks', $order));
        $this->assertSame(1, Order::where('user_id', $user->id)->count());
        $this->assertSame(1, Order::where('user_id', $user->id)->where('idempotency_key', 'IDEM-1')->count());
    }

    public function test_reusing_key_for_different_checkout_is_rejected_and_preserves_cart(): void
    {
        $user = $this->makeUser();
        $productA = $this->makeProduct(['name' => 'الف', 'price' => 300000]);
        $productB = $this->makeProduct(['name' => 'ب', 'price' => 400000]);
        $this->actingAs($user)->post(route('cart.add', $productA), ['quantity' => 1]);
        $this->actingAs($user)->post(route('checkout.store'), $this->payload(['idempotency_key' => 'IDEM-2']))->assertRedirect();
        $order = Order::where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)->post(route('cart.add', $productB), ['quantity' => 1]);
        $response = $this->actingAs($user)->post(route('checkout.store'), $this->payload(['idempotency_key' => 'IDEM-2']));
        $response->assertSessionHas('error');
        $this->assertSame(1, Order::where('user_id', $user->id)->count());
        $this->assertSame($order->id, Order::where('user_id', $user->id)->firstOrFail()->id);
        $this->assertSame(1, app(CartService::class)->current()->items()->count());
        $this->assertDatabaseHas('cart_items', ['product_id' => $productB->id]);
    }

    public function test_database_unique_constraint_blocks_duplicate_idempotency_keys(): void
    {
        $user = $this->makeUser();
        $base = [
            'order_number' => 'NX-TEST-0001', 'user_id' => $user->id, 'status' => 'pending_confirmation',
            'payment_status' => 'unpaid', 'subtotal' => 1000, 'discount_total' => 0, 'shipping_total' => 0,
            'total' => 1000, 'idempotency_key' => 'RACE-KEY',
        ];
        Order::create($base);

        $this->expectException(QueryException::class);
        Order::create(array_merge($base, ['order_number' => 'NX-TEST-0002']));
    }

    public function test_failed_validation_or_stock_error_does_not_clear_cart(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 300000, 'type' => 'software', 'track_stock' => true, 'stock_quantity' => 5]);
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 2])->assertRedirect();
        $product->update(['stock_quantity' => 1]);

        $response = $this->actingAs($user)->post(route('checkout.store'), $this->payload(['idempotency_key' => 'FAIL-1']));
        $response->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(1, app(CartService::class)->current()->items()->count());
    }
}
