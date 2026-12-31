<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundItem;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Services\OrderService;
use App\Services\RefundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RefundAccountingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['nexora.shipping.flat_rate' => 0, 'nexora.shipping.free_shipping_enabled' => true]);
    }

    private function paidOrder(User $user, array $lines): Order
    {
        foreach ($lines as $line) {
            $this->actingAs($user)->post(route('cart.add', $line['product']), ['quantity' => $line['quantity'] ?? 1])->assertRedirect();
        }
        $this->actingAs($user)->post(route('checkout.store'), [
            'billing_name' => 'خریدار آزمایشی',
            'billing_phone' => '09120000000',
            'billing_email' => $user->email,
        ])->assertRedirect();
        $order = Order::where('user_id', $user->id)->latest('id')->firstOrFail();
        app(OrderService::class)->markPaid($order, 'bank_transfer', 'REF-'.$order->id);

        return $order->fresh(['items']);
    }

    public function test_full_refund_of_single_product_order_revokes_entitlement(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['price' => 400000]);
        $order = $this->paidOrder($user, [['product' => $product]]);
        $license = License::where('order_item_id', $order->items->first()->id)->firstOrFail();

        $refund = app(RefundService::class)->completeRefund($order, 400000, 'BANK-RF-1', $admin->id);

        $this->assertSame(400000, $refund->amount);
        $this->assertSame(1, RefundItem::where('refund_id', $refund->id)->count());
        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertSame('revoked', $license->fresh()->status);
        $this->assertSame('refunded', Payment::where('order_id', $order->id)->where('status', 'refunded')->firstOrFail()->status);
    }

    public function test_partial_amount_refund_does_not_revoke_entitlements(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['price' => 400000]);
        $order = $this->paidOrder($user, [['product' => $product]]);
        $license = License::where('user_id', $user->id)->firstOrFail();

        $refund = app(RefundService::class)->completeRefund($order, 100000, 'BANK-RF-2', $admin->id);

        $this->assertSame(0, RefundItem::where('refund_id', $refund->id)->count());
        $this->assertSame('partially_refunded', $order->fresh()->payment_status);
        // Partial financial refund keeps the fulfilment lifecycle (digital order = completed).
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame('active', $license->fresh()->status);
        $this->assertSame('verified', Payment::where('order_id', $order->id)->where('status', 'verified')->firstOrFail()->status);
    }

    public function test_partial_item_refund_in_multi_product_order_only_revokes_that_item(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $a = $this->makeProduct(['name' => 'محصول الف', 'price' => 300000]);
        $b = $this->makeProduct(['name' => 'محصول ب', 'price' => 700000]);
        $order = $this->paidOrder($user, [['product' => $a], ['product' => $b]]);
        $itemA = $order->items->firstWhere('product_id', $a->id);
        $itemB = $order->items->firstWhere('product_id', $b->id);
        $licenseA = License::where('order_item_id', $itemA->id)->firstOrFail();
        $licenseB = License::where('order_item_id', $itemB->id)->firstOrFail();

        app(RefundService::class)->completeRefund($order, 300000, 'BANK-RF-3', $admin->id, null, 'درخواست مشتری', null, [
            ['order_item_id' => $itemA->id, 'quantity' => 1, 'amount' => 300000],
        ]);

        $this->assertSame('revoked', $licenseA->fresh()->status);
        $this->assertSame('active', $licenseB->fresh()->status);
        $this->assertFalse((bool) $itemA->fresh()->download_access);
        $this->assertTrue((bool) $itemB->fresh()->download_access);
        $this->assertSame('partially_refunded', $order->fresh()->payment_status);

        // Refunding the remaining item fully refunds the order and revokes only the second license.
        app(RefundService::class)->completeRefund($order, 700000, 'BANK-RF-4', $admin->id, null, null, null, [
            ['order_item_id' => $itemB->id, 'quantity' => 1, 'amount' => 700000],
        ]);
        $this->assertSame('revoked', $licenseB->fresh()->status);
        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertSame(1000000, (int) Refund::where('order_id', $order->id)->sum('amount'));
    }

    public function test_multiple_licenses_for_quantity_are_revoked_unit_by_unit(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['price' => 100000]);
        $order = $this->paidOrder($user, [['product' => $product, 'quantity' => 3]]);
        $item = $order->items->firstOrFail();
        $this->assertSame(3, License::where('order_item_id', $item->id)->count());

        app(RefundService::class)->completeRefund($order, 100000, 'BANK-RF-5', $admin->id, null, null, null, [
            ['order_item_id' => $item->id, 'quantity' => 1, 'amount' => 100000],
        ]);
        $this->assertSame(1, License::where('order_item_id', $item->id)->where('status', 'revoked')->count());
        $this->assertSame(2, License::where('order_item_id', $item->id)->where('status', 'active')->count());
        $this->assertTrue((bool) $item->fresh()->download_access);

        // Over-refunding units beyond the purchased quantity is rejected.
        try {
            app(RefundService::class)->completeRefund($order, 200000, 'BANK-RF-X', $admin->id, null, null, null, [
                ['order_item_id' => $item->id, 'quantity' => 3, 'amount' => 200000],
            ]);
            $this->fail('Expected over-quantity refund to be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('تعداد بازپرداخت', $e->getMessage());
        }

        app(RefundService::class)->completeRefund($order, 200000, 'BANK-RF-6', $admin->id, null, null, null, [
            ['order_item_id' => $item->id, 'quantity' => 2, 'amount' => 200000],
        ]);
        $this->assertSame(3, License::where('order_item_id', $item->id)->where('status', 'revoked')->count());
        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertFalse((bool) $item->fresh()->download_access);
    }

    public function test_refunds_cannot_exceed_paid_amount_across_multiple_partial_refunds(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['price' => 400000]);
        $order = $this->paidOrder($user, [['product' => $product]]);
        $service = app(RefundService::class);

        $service->completeRefund($order, 150000, 'RF-A', $admin->id);
        $service->completeRefund($order->fresh(), 150000, 'RF-B', $admin->id);
        $this->assertSame('partially_refunded', $order->fresh()->payment_status);

        $this->expectException(\RuntimeException::class);
        $service->completeRefund($order->fresh(), 200000, 'RF-C', $admin->id);
    }

    public function test_return_request_must_belong_to_the_same_order(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['price' => 200000]);
        $order1 = $this->paidOrder($user, [['product' => $product]]);
        $order2 = $this->paidOrder($user, [['product' => $product]]);
        $return = ReturnRequest::create(['order_id' => $order2->id, 'user_id' => $user->id, 'reason' => 'دلیل بازگشت آزمایشی', 'status' => 'requested']);

        try {
            app(RefundService::class)->completeRefund($order1, 200000, 'RF-RET', $admin->id, $return->id);
            $this->fail('Expected foreign return request to be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('درخواست بازگشت', $e->getMessage());
        }
        $this->assertSame(0, Refund::count());
        $this->assertSame('paid', $order1->fresh()->payment_status);
    }

    public function test_duplicate_refund_for_same_return_request_is_rejected(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['price' => 300000]);
        $order = $this->paidOrder($user, [['product' => $product]]);
        $return = ReturnRequest::create(['order_id' => $order->id, 'user_id' => $user->id, 'reason' => 'دلیل بازگشت آزمایشی', 'status' => 'received']);
        $service = app(RefundService::class);

        $service->completeRefund($order, 100000, 'RF-DUP-1', $admin->id, $return->id);
        $this->assertSame('refunded', $return->fresh()->status);

        $this->expectException(\RuntimeException::class);
        $service->completeRefund($order->fresh(), 100000, 'RF-DUP-2', $admin->id, $return->id);
    }

    public function test_invalid_item_or_amount_failure_leaves_no_partial_refund_record(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $a = $this->makeProduct(['price' => 200000]);
        $b = $this->makeProduct(['price' => 300000]);
        $order = $this->paidOrder($user, [['product' => $a], ['product' => $b]]);
        $itemA = $order->items->firstWhere('product_id', $a->id);

        // Item amount sum larger than the total refund amount is rejected before persistence.
        try {
            app(RefundService::class)->completeRefund($order, 100000, 'RF-BAD', $admin->id, null, null, null, [
                ['order_item_id' => $itemA->id, 'quantity' => 1, 'amount' => 200000],
            ]);
            $this->fail('Expected mismatched item amount to be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('جمع مبلغ', $e->getMessage());
        }
        $this->assertSame(0, Refund::count());
        $this->assertSame(0, RefundItem::count());
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_failure_halfway_through_transaction_rolls_back_refund(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['price' => 250000]);
        $order = $this->paidOrder($user, [['product' => $product]]);
        $license = License::where('user_id', $user->id)->firstOrFail();

        RefundItem::creating(function () {
            throw new \RuntimeException('simulated refund failure');
        });

        try {
            app(RefundService::class)->completeRefund($order, 250000, 'RF-HALF', $admin->id);
            $this->fail('Expected simulated failure.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('simulated refund failure', $e->getMessage());
        } finally {
            RefundItem::flushEventListeners();
        }

        $this->assertSame(0, Refund::count());
        $this->assertSame(0, RefundItem::count());
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('active', $license->fresh()->status);
    }
}
