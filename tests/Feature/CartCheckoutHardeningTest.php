<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductPlan;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartCheckoutHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['nexora.shipping.flat_rate' => 0, 'nexora.shipping.free_shipping_enabled' => true]);
    }

    private function plan(Product $product, string $name, int $price): ProductPlan
    {
        return ProductPlan::create([
            'product_id' => $product->id, 'name' => $name, 'price_type' => 'one_time', 'price' => $price, 'is_active' => true,
        ]);
    }

    private function variant(Product $product, string $name, ?int $price = null, int $stock = 10): ProductVariant
    {
        return ProductVariant::create([
            'product_id' => $product->id, 'name' => $name, 'price' => $price, 'stock_quantity' => $stock, 'is_active' => true,
        ]);
    }

    private function guestCart(array $items): Cart
    {
        session(['cart_session' => 'guest-session-1']);
        $cart = Cart::create(['session_id' => 'guest-session-1']);
        foreach ($items as $item) {
            $cart->items()->create($item + ['quantity' => 1, 'unit_price' => 100000]);
        }

        return $cart;
    }

    public function test_merge_on_login_keeps_same_product_different_plans_separate(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 100000]);
        $planA = $this->plan($product, 'طرح الف', 100000);
        $planB = $this->plan($product, 'طرح ب', 250000);
        $this->guestCart([['product_id' => $product->id, 'plan_id' => $planA->id]]);

        $this->actingAs($user);
        $service = app(CartService::class);
        $service->add($product, $planB->id, null, 1);
        $service->mergeOnLogin($user->id);

        $cart = $service->current();
        $this->assertSame(2, $cart->items()->count());
        $this->assertDatabaseHas('cart_items', ['cart_id' => $cart->id, 'plan_id' => $planA->id, 'quantity' => 1]);
        $this->assertDatabaseHas('cart_items', ['cart_id' => $cart->id, 'plan_id' => $planB->id, 'quantity' => 1]);
    }

    public function test_merge_on_login_keeps_variants_separate_and_merges_identical_variants_with_cap(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 100000, 'type' => 'hardware', 'track_stock' => true, 'stock_quantity' => 500]);
        $variantA = $this->variant($product, 'مشکی', null, 500);
        $variantB = $this->variant($product, 'سفید', null, 500);
        $this->guestCart([
            ['product_id' => $product->id, 'variant_id' => $variantA->id, 'quantity' => 70],
            ['product_id' => $product->id, 'variant_id' => $variantB->id, 'quantity' => 3],
            ['product_id' => $product->id, 'variant_id' => null, 'quantity' => 2],
        ]);

        $this->actingAs($user);
        $service = app(CartService::class);
        $service->add($product, null, $variantA->id, 40);
        $service->mergeOnLogin($user->id);

        $cart = $service->current();
        $this->assertSame(3, $cart->items()->count());
        $this->assertSame(100, (int) $cart->items()->where('variant_id', $variantA->id)->firstOrFail()->quantity);
        $this->assertSame(3, (int) $cart->items()->where('variant_id', $variantB->id)->firstOrFail()->quantity);
        $this->assertSame(2, (int) $cart->items()->whereNull('variant_id')->firstOrFail()->quantity);
        // The guest cart is removed after merging.
        $this->assertDatabaseMissing('carts', ['session_id' => 'guest-session-1']);
    }

    public function test_merge_on_login_keeps_different_products_separate(): void
    {
        $user = $this->makeUser();
        $productA = $this->makeProduct(['name' => 'الف', 'price' => 100000]);
        $productB = $this->makeProduct(['name' => 'ب', 'price' => 200000]);
        $this->guestCart([['product_id' => $productA->id]]);

        $this->actingAs($user);
        $service = app(CartService::class);
        $service->add($productB, null, null, 1);
        $service->mergeOnLogin($user->id);

        $cart = $service->current();
        $this->assertSame(2, $cart->items()->count());
        $this->assertDatabaseHas('cart_items', ['cart_id' => $cart->id, 'product_id' => $productA->id]);
        $this->assertDatabaseHas('cart_items', ['cart_id' => $cart->id, 'product_id' => $productB->id]);
    }

    public function test_cart_summary_detects_product_plan_and_variant_price_changes(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 100000]);
        $plan = $this->plan($product, 'حرفه‌ای', 200000);
        $variant = $this->variant($product, 'استاندارد', 250000);
        $this->actingAs($user);
        $service = app(CartService::class);
        $this->assertTrue($service->add($product, null, null, 1)['ok']);
        $this->assertTrue($service->add($product, $plan->id, null, 1)['ok']);
        $this->assertTrue($service->add($product, null, $variant->id, 1)['ok']);

        $product->update(['price' => 120000]);
        $plan->update(['price' => 230000]);
        $variant->update(['price' => 260000]);
        // Refresh the product model instance used by cart items.
        $summary = $service->summary();

        $this->assertSame(3, count($summary['price_changes']));
        $this->assertSame(120000 + 230000 + 260000, $summary['subtotal']);
        $this->assertSame(120000 + 230000 + 260000, $summary['total']);
    }

    public function test_inactive_or_deleted_product_is_reported_and_blocks_checkout(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 150000]);
        $this->actingAs($user);
        $service = app(CartService::class);
        $service->add($product, null, null, 1);

        $product->update(['is_active' => false]);
        $summary = $service->summary();
        $this->assertCount(1, $summary['issues']);
        $this->assertSame(0, $summary['subtotal']);
        $this->actingAs($user)->get(route('cart.index'))->assertOk();
        $this->actingAs($user)->post(route('checkout.store'), [
            'billing_name' => 'خریدار', 'billing_phone' => '09120000000',
        ])->assertSessionHas('error');
        $this->assertSame(0, Order::count());

        $product->update(['is_active' => true]);
        $product->delete();
        $this->actingAs($user)->get(route('cart.index'))->assertOk()->assertSee('محصول ناموجود');
        $this->expectException(\RuntimeException::class);
        app(OrderService::class)->createFromCart($user, ['billing_name' => 'خریدار', 'billing_phone' => '09120000000']);
    }

    public function test_expired_discount_is_removed_from_summary(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 500000]);
        $discount = Discount::create([
            'code' => 'SOON', 'type' => 'fixed', 'value' => 50000, 'is_active' => true,
            'starts_at' => now()->subDay(), 'expires_at' => now()->addHour(), 'max_uses' => 10,
        ]);
        $this->actingAs($user);
        $service = app(CartService::class);
        $service->add($product, null, null, 1);
        $this->assertTrue($service->applyDiscount('SOON')['ok']);
        $this->assertSame(450000, $service->summary()['total']);

        $discount->update(['expires_at' => now()->subMinute()]);
        $summary = $service->summary();
        $this->assertNull($summary['discount']);
        $this->assertSame(500000, $summary['total']);
        $this->assertNull(session('discount_code'));
    }

    public function test_quantity_update_cannot_exceed_available_stock(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 200000, 'type' => 'hardware', 'track_stock' => true, 'stock_quantity' => 2]);
        $this->actingAs($user);
        $service = app(CartService::class);
        $this->assertFalse($service->add($product, null, null, 3)['ok']);
        $this->assertTrue($service->add($product, null, null, 1)['ok']);
        $item = $service->current()->items()->firstOrFail();

        $result = $service->updateQuantity($item->id, 5);
        $this->assertFalse($result['ok']);
        $this->assertSame(1, (int) $item->fresh()->quantity);

        $result = $service->updateQuantity($item->id, 2);
        $this->assertTrue($result['ok']);
        $this->assertSame(2, (int) $item->fresh()->quantity);
    }

    public function test_zero_stock_rejected_unlimited_stock_allowed_and_free_products_supported(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);
        $service = app(CartService::class);

        $zero = $this->makeProduct(['price' => 100000, 'type' => 'hardware', 'track_stock' => true, 'stock_quantity' => 0]);
        $this->assertFalse($service->add($zero)['ok']);

        $unlimited = $this->makeProduct(['price' => 100000, 'type' => 'hardware', 'track_stock' => false]);
        $this->assertTrue($service->add($unlimited, null, null, 50)['ok']);

        $free = $this->makeProduct(['price_type' => 'free', 'price' => 0, 'type' => 'software', 'track_stock' => true, 'stock_quantity' => 1]);
        $this->assertTrue($service->add($free)['ok']);
        $summary = $service->summary();
        $this->assertSame(5000000, $summary['subtotal']);
    }
}
