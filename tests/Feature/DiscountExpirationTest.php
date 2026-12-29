<?php

namespace Tests\Feature;

use App\Models\Discount;
use App\Models\DiscountReservation;
use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DiscountExpirationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config([
            'nexora.shipping.flat_rate' => 0,
            'nexora.shipping.free_shipping_enabled' => true,
            'nexora.inventory.reservation_hours' => 48,
            'nexora.inventory.discount_reservation_hours' => 48,
        ]);
    }

    private function discount(string $code = 'EXPIRE10', int $maxUses = 1): Discount
    {
        return Discount::create([
            'code' => $code, 'type' => 'fixed', 'value' => 100000, 'is_active' => true,
            'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth(), 'max_uses' => $maxUses,
        ]);
    }

    private function order(User $user, Product $product, ?Discount $discount = null, array $extra = []): Order
    {
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => $extra['quantity'] ?? 1])->assertRedirect();
        if ($discount) {
            $this->actingAs($user)->post(route('cart.discount'), ['code' => $discount->code])->assertRedirect();
        }
        $this->actingAs($user)->post(route('checkout.store'), array_merge([
            'billing_name' => 'خریدار', 'billing_phone' => '09120000000',
            'recipient_name' => 'گیرنده', 'shipping_phone' => '09120000000',
            'city' => 'یزد', 'address' => 'نشانی آزمایشی',
        ], $extra['payload'] ?? []))->assertRedirect();

        return Order::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    private function ageDiscountReservation(Order $order, int $hours = 49): void
    {
        DB::table('discount_reservations')->where('order_id', $order->id)->update([
            'created_at' => now()->subHours($hours),
            'updated_at' => now()->subHours($hours),
        ]);
    }

    public function test_digital_only_order_discount_reservation_expires_without_inventory(): void
    {
        $user = $this->makeUser();
        $discount = $this->discount();
        $product = $this->makeProduct(['price' => 1000000, 'type' => 'software']);
        $order = $this->order($user, $product, $discount);

        $this->assertSame(0, InventoryReservation::where('order_id', $order->id)->count());
        $reservation = DiscountReservation::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('reserved', $reservation->status);

        $this->ageDiscountReservation($order);
        $this->artisan('nexora:expire')->assertSuccessful();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('released', $reservation->fresh()->status);
        $this->assertSame(0, $discount->fresh()->used_count);
    }

    public function test_physical_order_with_stock_tracking_releases_stock_and_discount(): void
    {
        $user = $this->makeUser();
        $discount = $this->discount();
        $product = $this->makeProduct(['price' => 500000, 'type' => 'hardware', 'track_stock' => true, 'stock_quantity' => 5]);
        $order = $this->order($user, $product, $discount);
        $inventoryReservation = InventoryReservation::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('active', $inventoryReservation->status);
        $this->assertSame(4, app(InventoryService::class)->available($product->fresh(), null));

        DB::table('inventory_reservations')->where('order_id', $order->id)->update(['expires_at' => now()->subMinute()]);
        $this->ageDiscountReservation($order);
        $this->artisan('nexora:expire')->assertSuccessful();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('released', $inventoryReservation->fresh()->status);
        $this->assertSame('released', DiscountReservation::where('order_id', $order->id)->firstOrFail()->status);
        $this->assertSame(5, app(InventoryService::class)->available($product->fresh(), null));
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_physical_order_without_stock_tracking_still_expires_discount(): void
    {
        $user = $this->makeUser();
        $discount = $this->discount();
        $product = $this->makeProduct(['price' => 500000, 'type' => 'hardware', 'track_stock' => false]);
        $order = $this->order($user, $product, $discount);
        $this->assertSame(0, InventoryReservation::where('order_id', $order->id)->count());
        $this->ageDiscountReservation($order);

        $this->artisan('nexora:expire')->assertSuccessful();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('released', DiscountReservation::where('order_id', $order->id)->firstOrFail()->status);
    }

    public function test_mixed_order_releases_all_reservations(): void
    {
        $user = $this->makeUser();
        $discount = $this->discount();
        $digital = $this->makeProduct(['price' => 300000, 'type' => 'software']);
        $hardware = $this->makeProduct(['price' => 600000, 'type' => 'hardware', 'track_stock' => true, 'stock_quantity' => 3]);
        $this->actingAs($user)->post(route('cart.add', $digital), ['quantity' => 1])->assertRedirect();
        $this->actingAs($user)->post(route('cart.add', $hardware), ['quantity' => 2])->assertRedirect();
        $this->actingAs($user)->post(route('cart.discount'), ['code' => $discount->code])->assertRedirect();
        $this->actingAs($user)->post(route('checkout.store'), [
            'billing_name' => 'خریدار', 'billing_phone' => '09120000000',
            'recipient_name' => 'گیرنده', 'shipping_phone' => '09120000000', 'city' => 'یزد', 'address' => 'نشانی',
        ])->assertRedirect();
        $order = Order::where('user_id', $user->id)->firstOrFail();
        DB::table('inventory_reservations')->where('order_id', $order->id)->update(['expires_at' => now()->subMinute()]);
        $this->ageDiscountReservation($order);

        $this->artisan('nexora:expire')->assertSuccessful();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(0, InventoryReservation::where('order_id', $order->id)->where('status', 'active')->count());
        $this->assertSame('released', DiscountReservation::where('order_id', $order->id)->firstOrFail()->status);
        $this->assertSame(3, $hardware->fresh()->stock_quantity);
    }

    public function test_paid_order_reservation_is_never_released(): void
    {
        $user = $this->makeUser();
        $discount = $this->discount();
        $product = $this->makeProduct(['price' => 1000000, 'type' => 'software']);
        $order = $this->order($user, $product, $discount);
        app(OrderService::class)->markPaid($order, 'bank_transfer', 'REF-PAID-EXP');
        $this->assertSame('consumed', DiscountReservation::where('order_id', $order->id)->firstOrFail()->status);

        // Simulate a reservation that stayed reserved while the order is already paid.
        DB::table('discount_reservations')->where('order_id', $order->id)->update(['status' => 'reserved', 'created_at' => now()->subDays(4)]);
        $discount->update(['used_count' => 0]);
        $this->artisan('nexora:expire')->assertSuccessful();

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertNotSame('cancelled', $order->fresh()->status);
        $this->assertSame('consumed', DiscountReservation::where('order_id', $order->id)->firstOrFail()->status);
        $this->assertSame(1, $discount->fresh()->used_count);
    }

    public function test_cancelled_order_and_repeated_expiration_are_idempotent(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 500000, 'type' => 'hardware', 'track_stock' => true, 'stock_quantity' => 2]);
        $order = $this->order($user, $product);
        DB::table('inventory_reservations')->where('order_id', $order->id)->update(['expires_at' => now()->subMinute()]);

        $this->artisan('nexora:expire')->assertSuccessful();
        $this->assertSame('cancelled', $order->fresh()->status);
        $movementCount = InventoryMovement::where('reference', $order->order_number)->count();
        $this->assertGreaterThanOrEqual(1, $movementCount);

        // Running again is safe and produces no duplicate release movements.
        $this->artisan('nexora:expire')->assertSuccessful();
        $this->assertSame($movementCount, InventoryMovement::where('reference', $order->order_number)->count());
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(2, $product->fresh()->stock_quantity);
    }
}
