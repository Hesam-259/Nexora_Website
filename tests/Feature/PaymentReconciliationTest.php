<?php

namespace Tests\Feature;

use App\Models\InventoryReservation;
use App\Models\License;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentReconciliationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config([
            'nexora.shipping.flat_rate' => 0,
            'nexora.shipping.free_shipping_enabled' => true,
            'nexora.payments.online_enabled' => true,
            'nexora.payments.gateways.zarinpal.enabled' => true,
            'nexora.payments.gateways.zarinpal.merchant_id' => 'test-merchant-id',
            'nexora.payments.gateways.zarinpal.sandbox' => true,
        ]);
    }

    private function checkoutOrder(User $user, array $attributes = [], int $quantity = 1): Order
    {
        $product = $this->makeProduct(array_merge(['price' => 500000], $attributes));
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => $quantity])->assertRedirect();
        $this->actingAs($user)->post(route('checkout.store'), [
            'billing_name' => 'خریدار آزمایشی',
            'billing_phone' => '09120000000',
            'billing_email' => $user->email,
            'recipient_name' => 'گیرنده',
            'shipping_phone' => '09120000000',
            'city' => 'یزد',
            'address' => 'نشانی آزمایشی',
        ])->assertRedirect();

        return Order::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    private function addGatewayPayment(Order $order, string $authority, ?int $amount = null, string $status = 'pending'): Payment
    {
        return Payment::create([
            'order_id' => $order->id,
            'provider' => 'zarinpal',
            'provider_ref' => $authority,
            'amount' => $amount ?? $order->total,
            'status' => $status,
        ]);
    }

    private function fakeVerify(string $refId = '777777'): void
    {
        Http::fake([
            '*verify.json' => Http::response(['data' => ['code' => 100, 'ref_id' => $refId]], 200),
        ]);
    }

    private function gatewayCallback(Order $order, string $authority, string $status = 'OK')
    {
        return $this->get(route('payments.callback', ['gateway' => 'zarinpal', 'order' => $order->id]).'?Authority='.$authority.'&Status='.$status);
    }

    public function test_manual_payment_does_not_overwrite_pending_online_attempt(): void
    {
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user);
        $online = $this->addGatewayPayment($order, 'AUTH-ONLINE-0001');

        app(OrderService::class)->markPaid($order, 'bank_transfer', 'MANUAL-REF-1');

        $order->refresh();
        $online->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('zarinpal', $online->provider);
        $this->assertSame('AUTH-ONLINE-0001', $online->provider_ref);
        $this->assertNull($online->ref_id);
        $this->assertSame('pending', $online->status);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id, 'provider' => 'bank_transfer', 'provider_ref' => 'MANUAL-REF-1', 'status' => 'verified',
        ]);
        $this->assertSame(1, Payment::where('order_id', $order->id)->where('status', 'verified')->count());
    }

    public function test_late_online_callback_after_manual_payment_is_flagged_for_review(): void
    {
        $this->fakeVerify('888888');
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user);
        $online = $this->addGatewayPayment($order, 'AUTH-ONLINE-LATE');
        app(OrderService::class)->markPaid($order, 'bank_transfer', 'MANUAL-REF-2');

        $response = $this->gatewayCallback($order, 'AUTH-ONLINE-LATE');

        $response->assertSessionHas('error');
        $response->assertSessionMissing('success');
        $order->refresh();
        $online->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('verified_pending_settlement', $online->status);
        $this->assertSame('duplicate_payment_for_paid_order', $online->settlement_error);
        $this->assertSame('888888', $online->ref_id);
        $this->assertSame(1, Payment::where('order_id', $order->id)->where('status', 'verified')->count());
        $this->assertSame(1, License::where('user_id', $user->id)->count());
    }

    public function test_customer_successful_online_payment_after_manual_confirmation_is_not_credited_twice(): void
    {
        $this->fakeVerify('999999');
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user);
        app(OrderService::class)->markPaid($order, 'manual', 'MANUAL-REF-3');
        $second = $this->addGatewayPayment($order, 'AUTH-ONLINE-SECOND');

        $response = $this->gatewayCallback($order, 'AUTH-ONLINE-SECOND');

        $response->assertSessionHas('error');
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('verified_pending_settlement', $second->fresh()->status);
        $this->assertSame('duplicate_payment_for_paid_order', $second->fresh()->settlement_error);
        $this->assertSame(1, Payment::where('order_id', $order->id)->where('status', 'verified')->count());
        $this->assertSame(1, License::where('user_id', $user->id)->count());
    }

    public function test_two_different_successful_gateway_attempts_settle_only_once(): void
    {
        $this->fakeVerify('111111');
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user);
        $first = $this->addGatewayPayment($order, 'AUTH-ONE-0001');
        $second = $this->addGatewayPayment($order, 'AUTH-TWO-0002');

        $this->gatewayCallback($order, 'AUTH-ONE-0001')->assertSessionHas('success');
        $this->gatewayCallback($order, 'AUTH-TWO-0002')->assertSessionHas('error');

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('verified', $first->fresh()->status);
        $this->assertSame('verified_pending_settlement', $second->fresh()->status);
        $this->assertSame('duplicate_payment_for_paid_order', $second->fresh()->settlement_error);
        $this->assertSame(1, Payment::where('order_id', $order->id)->where('status', 'verified')->count());
        $this->assertSame(1, License::where('user_id', $user->id)->count());
    }

    public function test_repeated_manual_confirmation_is_idempotent(): void
    {
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user);
        $service = app(OrderService::class);

        $service->markPaid($order, 'bank_transfer', 'MANUAL-REPEAT');
        $service->markPaid($order->fresh(), 'bank_transfer', 'MANUAL-REPEAT');
        $service->markPaid($order->fresh(), 'manual', 'ANOTHER-REF');

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(1, Payment::where('order_id', $order->id)->where('status', 'verified')->count());
        $this->assertSame(1, License::where('user_id', $user->id)->count());
    }

    public function test_payment_reference_cannot_be_reused_by_another_order(): void
    {
        $user = $this->makeUser();
        $first = $this->checkoutOrder($user);
        $second = $this->checkoutOrder($user);
        $service = app(OrderService::class);
        $service->markPaid($first, 'bank_transfer', 'REF-SHARED');

        try {
            $service->markPaid($second, 'bank_transfer', 'REF-SHARED');
            $this->fail('Expected reused payment reference to be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('مرجع', $e->getMessage());
        }
        $this->assertSame('unpaid', $second->fresh()->payment_status);
    }

    public function test_reconciliation_runs_before_reservation_expiration_and_commits_once(): void
    {
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user, ['track_stock' => true, 'stock_quantity' => 5]);
        $payment = $this->addGatewayPayment($order, 'AUTH-RECON-1');
        $payment->update(['status' => 'verified_pending_settlement', 'ref_id' => 'REF-RECON-1', 'verified_at' => now()->subHour()]);
        InventoryReservation::where('order_id', $order->id)->update(['expires_at' => now()->subHour()]);

        $this->artisan('nexora:expire')->assertExitCode(0);

        $order->refresh();
        $product = Product::findOrFail($order->items->first()->product_id);
        $payment->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('verified', $payment->status);
        $this->assertSame('committed', InventoryReservation::where('order_id', $order->id)->firstOrFail()->status);
        $this->assertSame(4, (int) $product->stock_quantity);

        // Running the scheduler again must not change anything.
        $this->artisan('nexora:expire')->assertExitCode(0);
        $this->assertSame(4, (int) $product->fresh()->stock_quantity);
        $this->assertSame(1, Payment::where('order_id', $order->id)->where('status', 'verified')->count());
    }

    public function test_failed_settlement_blocks_reservation_expiration_and_escalates_after_timeout(): void
    {
        $this->fakeVerify('222222');
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user, ['track_stock' => true, 'stock_quantity' => 5]);
        $payment = $this->addGatewayPayment($order, 'AUTH-FAIL-RECON');
        InventoryReservation::where('order_id', $order->id)->update(['expires_at' => now()->subHour()]);

        $original = app(InventoryService::class);
        app()->instance(InventoryService::class, new class extends InventoryService
        {
            public function commitOrder(Order $order, ?int $userId = null): void
            {
                throw new \RuntimeException('simulated settlement failure');
            }
        });

        $this->gatewayCallback($order, 'AUTH-FAIL-RECON')->assertSessionHas('error');
        $payment->refresh();
        $this->assertSame('verified_pending_settlement', $payment->status);
        $this->assertStringContainsString('simulated settlement failure', (string) $payment->settlement_error);

        $this->artisan('nexora:expire')->assertExitCode(0);
        $order->refresh();
        $this->assertSame('pending_confirmation', $order->status);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('active', InventoryReservation::where('order_id', $order->id)->firstOrFail()->status);
        $this->assertSame(5, (int) Product::findOrFail($order->items->first()->product_id)->stock_quantity);

        // After the timeout, the unresolved verified payment is escalated for manual review.
        $payment->update(['verified_at' => now()->subHours(48)]);
        app(OrderService::class)->releaseExpiredReservations();
        $payment->refresh();
        $this->assertSame('settlement_timeout_manual_review', $payment->settlement_error);
        $this->assertSame('pending_confirmation', $order->fresh()->status);
        $this->assertSame('active', InventoryReservation::where('order_id', $order->id)->firstOrFail()->status);

        // Once the transient failure is gone, the scheduler settles the verified payment.
        app()->instance(InventoryService::class, $original);
        $this->artisan('nexora:expire')->assertExitCode(0);
        $order->refresh();
        $payment->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('verified', $payment->status);
        $this->assertNull($payment->settlement_error);
        $this->assertSame(4, (int) Product::findOrFail($order->items->first()->product_id)->stock_quantity);
    }

    public function test_delayed_callback_after_reservation_expiry_still_settles_and_never_double_commits(): void
    {
        $this->fakeVerify('333333');
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user, ['track_stock' => true, 'stock_quantity' => 5]);
        $payment = $this->addGatewayPayment($order, 'AUTH-DELAYED');
        InventoryReservation::where('order_id', $order->id)->update(['expires_at' => now()->subHour()]);

        $this->gatewayCallback($order, 'AUTH-DELAYED')->assertSessionHas('success');
        $this->assertSame('paid', $order->fresh()->payment_status);

        $this->artisan('nexora:expire')->assertExitCode(0);
        $this->assertSame(4, (int) Product::findOrFail($order->items->first()->product_id)->stock_quantity);
        $this->assertSame('committed', InventoryReservation::where('order_id', $order->id)->firstOrFail()->status);
    }
}
