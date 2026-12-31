<?php

namespace Tests\Feature;

use App\Models\Discount;
use App\Models\License;
use App\Models\Order;
use App\Models\Payment;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommerceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function addToCart($user, $product, array $payload = []): void
    {
        $this->actingAs($user)->post(route('cart.add', $product), $payload + ['quantity' => 1])->assertRedirect();
    }

    private function checkout($user, array $payload = [])
    {
        return $this->actingAs($user)->post(route('checkout.store'), $payload + [
            'billing_name' => 'خریدار آزمایشی',
            'billing_phone' => '09120000000',
            'billing_email' => $user->email,
        ]);
    }

    public function test_cart_add_uses_server_side_price(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 500000]);

        $this->actingAs($user)->post(route('cart.add', $product), [
            'quantity' => 2,
            'price' => 1, // tampering attempt
            'unit_price' => 1,
        ])->assertRedirect();

        $summary = app(CartService::class)->summary();
        $this->assertSame(2, $summary['count']);
        $this->assertSame(1000000, $summary['total']);
    }

    public function test_unpurchasable_product_cannot_be_added_to_cart(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price_type' => 'contact', 'price' => null]);

        $this->actingAs($user)->postJson(route('cart.add', $product))->assertJson(['ok' => false]);
    }

    public function test_checkout_creates_unpaid_order_with_invoice_and_no_license(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 1200000]);
        $this->addToCart($user, $product);

        $response = $this->checkout($user);
        $order = Order::where('user_id', $user->id)->firstOrFail();
        $response->assertRedirect(route('checkout.thanks', $order));

        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame(1200000, $order->total);
        $this->assertNotNull($order->invoice);
        $this->assertSame('issued', $order->invoice->status);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'pending']);
        $this->assertSame(0, License::where('user_id', $user->id)->count());
        $this->assertNull($order->paid_at);
    }

    public function test_mark_paid_requires_reference_and_issues_license(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 900000]);
        $this->addToCart($user, $product);
        $this->checkout($user);
        $order = Order::where('user_id', $user->id)->firstOrFail();
        $service = app(OrderService::class);

        try {
            $service->markPaid($order, 'bank_transfer', '   ');
            $this->fail('Expected exception for empty payment reference.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('مرجع', $e->getMessage());
        }
        $this->assertSame('unpaid', $order->fresh()->payment_status);

        $service->markPaid($order, 'bank_transfer', 'BANK-REF-123');
        $order->refresh();

        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'verified', 'provider_ref' => 'BANK-REF-123']);
        // One canonical verified payment; the unused checkout placeholder is cancelled, never
        // repurposed for a different provider.
        $this->assertSame(1, Payment::where('order_id', $order->id)->where('status', 'verified')->count());
        $this->assertSame(1, Payment::where('order_id', $order->id)->where('status', 'cancelled')->count());
        $this->assertSame(2, Payment::where('order_id', $order->id)->count());

        $license = License::where('user_id', $user->id)->firstOrFail();
        $this->assertStringStartsWith('NXR-', $license->license_key);
        $this->assertSame('active', $license->status);
        $this->assertSame($license->id, $order->items()->first()->license_id);

        // Payment confirmation is idempotent: retries cannot create a duplicate verified payment.
        $service->markPaid($order, 'bank_transfer', 'ANOTHER-REF');
        $this->assertSame(1, Payment::where('order_id', $order->id)->where('status', 'verified')->count());
        $this->assertSame(1, License::where('user_id', $user->id)->count());
    }

    public function test_admin_mark_paid_route_records_verified_payment(): void
    {
        $admin = $this->makeUser('super_admin');
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 800000]);
        $this->addToCart($user, $product);
        $this->checkout($user);
        $order = Order::where('user_id', $user->id)->firstOrFail();

        // Empty reference is rejected.
        $this->actingAs($admin)->post(route('admin.orders.paid', $order), ['provider' => 'bank_transfer', 'reference' => ''])
            ->assertSessionHasErrors();
        $this->assertSame('unpaid', $order->fresh()->payment_status);

        $this->actingAs($admin)->post(route('admin.orders.paid', $order), ['provider' => 'bank_transfer', 'reference' => 'TRX-778899'])
            ->assertRedirect();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'verified', 'provider_ref' => 'TRX-778899']);
    }

    public function test_free_product_order_is_auto_paid_and_fulfilled(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price_type' => 'free', 'price' => 0]);
        $this->addToCart($user, $product);

        $this->checkout($user);
        $order = Order::where('user_id', $user->id)->firstOrFail();

        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(0, $order->total);
        $this->assertSame(1, License::where('user_id', $user->id)->count());
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $product = $this->makeProduct(['price' => 300000]);
        $this->addToCart($owner, $product);
        $this->checkout($owner);
        $order = Order::where('user_id', $owner->id)->firstOrFail();

        $this->actingAs($other)->get(route('dashboard.orders.show', $order))->assertForbidden();
        $this->actingAs($owner)->get(route('dashboard.orders.show', $order))->assertOk();
    }

    public function test_discount_code_is_applied_server_side(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 1000000]);
        Discount::create([
            'code' => 'TEST10', 'type' => 'percent', 'value' => 10, 'is_active' => true,
            'starts_at' => now()->subDay(), 'expires_at' => now()->addDay(), 'max_uses' => 100,
        ]);
        $this->addToCart($user, $product);

        $this->actingAs($user)->post(route('cart.discount'), ['code' => 'TEST10'])->assertRedirect();
        $summary = app(CartService::class)->summary();
        $this->assertSame(100000, $summary['discount_total']);
        $this->assertSame(900000, $summary['total']);

        $this->checkout($user);
        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(900000, $order->total);
        $this->assertSame(100000, $order->discount_total);
    }
}
