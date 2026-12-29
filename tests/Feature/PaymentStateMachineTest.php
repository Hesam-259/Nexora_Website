<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\OrderService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentStateMachineTest extends TestCase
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

    private function addGatewayPayment(Order $order, string $authority = 'A0000000000000000000000000000001', ?int $amount = null, string $status = 'pending'): Payment
    {
        return Payment::create([
            'order_id' => $order->id,
            'provider' => 'zarinpal',
            'provider_ref' => $authority,
            'amount' => $amount ?? $order->total,
            'status' => $status,
        ]);
    }

    private function fakeVerify(array $data, int $httpStatus = 200): void
    {
        Http::fake([
            '*verify.json' => Http::response($data, $httpStatus),
            '*request.json' => Http::response(['data' => ['code' => 100, 'authority' => 'AUTH-INIT-0001']], 200),
        ]);
    }

    private function gatewayCallback(Order $order, string $authority = 'A0000000000000000000000000000001', string $status = 'OK')
    {
        return $this->get(route('payments.callback', ['gateway' => 'zarinpal', 'order' => $order->id]).'?Authority='.$authority.'&Status='.$status);
    }

    public function test_normal_payment_initiates_verifies_and_settles_once(): void
    {
        $this->fakeVerify(['data' => ['code' => 100, 'ref_id' => 987654]]);
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user);
        $this->assertSame('unpaid', $order->payment_status);

        $this->actingAs($user)->post(route('checkout.pay', $order), ['gateway' => 'zarinpal'])
            ->assertRedirect('https://sandbox.zarinpal.com/pg/StartPay/AUTH-INIT-0001');
        $payment = Payment::where('order_id', $order->id)->where('provider', 'zarinpal')->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('AUTH-INIT-0001', $payment->provider_ref);

        $response = $this->gatewayCallback($order, 'AUTH-INIT-0001');
        $response->assertRedirect(route('checkout.thanks', $order));
        $response->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(1, Payment::where('order_id', $order->id)->where('status', 'verified')->count());
        $this->assertSame(0, Payment::where('order_id', $order->id)->whereIn('status', ['pending', 'verified_pending_settlement'])->count());
        $payment->refresh();
        $this->assertSame('verified', $payment->status);
        $this->assertSame('AUTH-INIT-0001', $payment->provider_ref);
        $this->assertSame('987654', $payment->ref_id);
        $this->assertSame(1, License::where('user_id', $user->id)->count());
        $this->assertSame('paid', $order->invoice->fresh()->status);
    }

    public function test_gateway_rejection_marks_payment_failed_and_order_unpaid(): void
    {
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user);
        $payment = $this->addGatewayPayment($order);
        $this->fakeVerify(['data' => ['code' => -51]]);

        $response = $this->gatewayCallback($order, $payment->provider_ref, 'NOK');
        $response->assertRedirect(route('checkout.thanks', $order));
        $response->assertSessionHas('error');
        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame(0, License::where('user_id', $user->id)->count());
    }

    public function test_unknown_authority_is_rejected_without_changing_the_order(): void
    {
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user);
        $this->addGatewayPayment($order, 'KNOWN-AUTHORITY');

        $response = $this->gatewayCallback($order, 'UNKNOWN-AUTHORITY');
        $response->assertSessionHas('error');
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame('pending', Payment::where('provider_ref', 'KNOWN-AUTHORITY')->firstOrFail()->status);
    }

    public function test_incorrect_payment_amount_is_rejected(): void
    {
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user);
        $payment = $this->addGatewayPayment($order, 'A00000000000000000000000000000AMT', 499999);
        Http::fake();

        $response = $this->gatewayCallback($order, $payment->provider_ref);
        $response->assertSessionHas('error');
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('payment_amount_mismatch', $payment->fresh()->settlement_error);
        Http::assertNothingSent();
    }

    public function test_duplicate_callback_is_idempotent_and_creates_no_duplicates(): void
    {
        $this->fakeVerify(['data' => ['code' => 100, 'ref_id' => 222222]]);
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user);
        $payment = $this->addGatewayPayment($order, 'A00000000000000000000000000000DUP');

        $this->gatewayCallback($order, $payment->provider_ref)->assertSessionHas('success');
        $this->gatewayCallback($order, $payment->provider_ref)->assertSessionHas('success');

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(1, Payment::where('order_id', $order->id)->where('status', 'verified')->count());
        $this->assertSame(0, Payment::where('order_id', $order->id)->where('status', 'verified_pending_settlement')->count());
        $this->assertSame(1, License::where('user_id', $user->id)->count());
    }

    public function test_failed_settlement_keeps_verified_evidence_and_shows_error_until_retry(): void
    {
        $this->fakeVerify(['data' => ['code' => 100, 'ref_id' => 333333]]);
        $user = $this->makeUser();
        // Software product with stock tracking: settlement commits stock and can fail there.
        $order = $this->checkoutOrder($user, ['track_stock' => true, 'stock_quantity' => 2, 'price' => 500000]);
        $payment = $this->addGatewayPayment($order, 'A00000000000000000000000000000DBF');

        $original = app(InventoryService::class);
        app()->instance(InventoryService::class, new class extends InventoryService
        {
            public function commitOrder(Order $order, ?int $userId = null): void
            {
                throw new \RuntimeException('simulated database failure');
            }
        });

        $response = $this->gatewayCallback($order, $payment->provider_ref);
        $response->assertRedirect(route('checkout.thanks', $order));
        $response->assertSessionHas('error');
        $response->assertSessionMissing('success');

        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $payment->refresh();
        $this->assertSame('verified_pending_settlement', $payment->status);
        $this->assertSame('333333', $payment->ref_id);
        $this->assertStringContainsString('simulated database failure', (string) $payment->settlement_error);
        $this->assertSame(0, License::where('user_id', $user->id)->count());

        // Retry after the transient failure succeeds without creating a new payment.
        app()->instance(InventoryService::class, $original);
        $retry = $this->gatewayCallback($order, $payment->provider_ref);
        $retry->assertSessionHas('success');
        $this->assertSame('paid', $order->fresh()->payment_status);
        $payment->refresh();
        $this->assertSame('verified', $payment->status);
        $this->assertNull($payment->settlement_error);
        $this->assertSame(1, Payment::where('order_id', $order->id)->where('status', 'verified')->count());
        $this->assertSame(0, Payment::where('order_id', $order->id)->where('status', 'verified_pending_settlement')->count());
        $this->assertSame(1, License::where('user_id', $user->id)->count());
    }

    public function test_callback_after_order_cancellation_does_not_mark_it_paid(): void
    {
        $this->fakeVerify(['data' => ['code' => 100, 'ref_id' => 444444]]);
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user);
        $payment = $this->addGatewayPayment($order, 'A00000000000000000000000000000CAN');
        app(OrderService::class)->cancel($order->fresh());
        $this->assertSame('cancelled', $order->fresh()->status);

        $response = $this->gatewayCallback($order, $payment->provider_ref);
        $response->assertSessionHas('error');
        $response->assertSessionMissing('success');

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('unpaid', $order->payment_status);
        $payment->refresh();
        $this->assertSame('verified_pending_settlement', $payment->status);
        $this->assertSame('order_cancelled_before_callback', $payment->settlement_error);
        $this->assertSame('444444', $payment->ref_id);
        $this->assertSame(0, License::where('user_id', $user->id)->count());
    }

    public function test_gateway_timeout_leaves_payment_pending_and_order_unpaid(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user);
        $payment = $this->addGatewayPayment($order, 'A00000000000000000000000000000TMO');

        $response = $this->gatewayCallback($order, $payment->provider_ref);
        $response->assertSessionHas('error');
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_unexpected_or_malformed_gateway_response_is_not_success(): void
    {
        Http::fake(['*verify.json' => Http::response('<html>not json</html>', 500)]);
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user);
        $payment = $this->addGatewayPayment($order, 'A00000000000000000000000000000BAD');

        $response = $this->gatewayCallback($order, $payment->provider_ref);
        $response->assertSessionHas('error');
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_second_gateway_payment_on_paid_order_is_flagged_not_credited(): void
    {
        $this->fakeVerify(['data' => ['code' => 100, 'ref_id' => 555555]]);
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user);
        app(OrderService::class)->markPaid($order, 'bank_transfer', 'BANK-1');
        $this->assertSame('paid', $order->fresh()->payment_status);

        $second = $this->addGatewayPayment($order, 'A00000000000000000000000000000SEC');
        $response = $this->gatewayCallback($order, $second->provider_ref);
        $response->assertSessionHas('error');

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('verified_pending_settlement', $second->fresh()->status);
        $this->assertSame('duplicate_payment_for_paid_order', $second->fresh()->settlement_error);
        $this->assertSame(1, License::where('user_id', $user->id)->count());
    }

    public function test_provider_reference_is_unique_in_database(): void
    {
        $user = $this->makeUser();
        $order = $this->checkoutOrder($user);
        $this->addGatewayPayment($order, 'UNIQUE-AUTH-1');

        $this->expectException(QueryException::class);
        $this->addGatewayPayment($order, 'UNIQUE-AUTH-1');
    }
}
