<?php

namespace Tests\Feature;

use App\Models\Discount;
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

class RefundIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['nexora.shipping.flat_rate' => 0, 'nexora.shipping.free_shipping_enabled' => true]);
    }

    private function paidOrder(User $user, array $lines, array $checkout = []): Order
    {
        foreach ($lines as $line) {
            $payload = ['quantity' => $line['quantity'] ?? 1];
            if (! empty($line['plan_id'])) {
                $payload['plan_id'] = $line['plan_id'];
            }
            if (! empty($line['variant_id'])) {
                $payload['variant_id'] = $line['variant_id'];
            }
            $this->actingAs($user)->post(route('cart.add', $line['product']), $payload)->assertRedirect();
        }
        if (! empty($checkout['discount'])) {
            $this->actingAs($user)->post(route('cart.discount'), ['code' => $checkout['discount']])->assertRedirect();
        }
        $this->actingAs($user)->post(route('checkout.store'), array_merge([
            'billing_name' => 'خریدار آزمایشی',
            'billing_phone' => '09120000000',
            'billing_email' => $user->email,
            'recipient_name' => 'گیرنده',
            'shipping_phone' => '09120000000',
            'city' => 'یزد',
            'address' => 'نشانی آزمایشی',
        ], $checkout))->assertRedirect();

        $order = Order::where('user_id', $user->id)->latest('id')->firstOrFail();
        app(OrderService::class)->markPaid($order, 'bank_transfer', 'PAY-'.$order->id);

        return $order->fresh(['items']);
    }

    public function test_full_refund_with_only_one_selected_item_reconciles_all_entitlements(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $a = $this->makeProduct(['name' => 'الف', 'price' => 300000]);
        $b = $this->makeProduct(['name' => 'ب', 'price' => 700000]);
        $order = $this->paidOrder($user, [['product' => $a], ['product' => $b]]);
        $itemA = $order->items->firstWhere('product_id', $a->id);
        $itemB = $order->items->firstWhere('product_id', $b->id);
        $licenseA = License::where('order_item_id', $itemA->id)->firstOrFail();
        $licenseB = License::where('order_item_id', $itemB->id)->firstOrFail();

        $refund = app(RefundService::class)->completeRefund($order, 1000000, 'RF-FULL-ONE', $admin->id, null, null, null, [
            ['order_item_id' => $itemA->id, 'quantity' => 1, 'amount' => 300000],
        ]);

        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertSame('refunded', $order->fresh()->status);
        $this->assertSame('revoked', $licenseA->fresh()->status);
        $this->assertSame('revoked', $licenseB->fresh()->status);
        $this->assertFalse((bool) $itemA->fresh()->download_access);
        $this->assertFalse((bool) $itemB->fresh()->download_access);
        $this->assertSame(2, RefundItem::where('refund_id', $refund->id)->count());
        $this->assertSame(2, (int) RefundItem::where('refund_id', $refund->id)->sum('quantity'));
        $this->assertSame('refunded', Payment::where('order_id', $order->id)->where('status', 'refunded')->firstOrFail()->status);
    }

    public function test_full_refund_with_all_items_selected_revokes_every_license_unit(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $a = $this->makeProduct(['name' => 'الف', 'price' => 100000]);
        $b = $this->makeProduct(['name' => 'ب', 'price' => 200000]);
        $order = $this->paidOrder($user, [['product' => $a, 'quantity' => 2], ['product' => $b, 'quantity' => 1]]);
        $itemA = $order->items->firstWhere('product_id', $a->id);
        $itemB = $order->items->firstWhere('product_id', $b->id);
        $this->assertSame(3, License::where('user_id', $user->id)->count());

        app(RefundService::class)->completeRefund($order, 400000, 'RF-FULL-ALL', $admin->id, null, null, null, [
            ['order_item_id' => $itemA->id, 'quantity' => 2, 'amount' => 200000],
            ['order_item_id' => $itemB->id, 'quantity' => 1, 'amount' => 200000],
        ]);

        $this->assertSame(3, License::where('user_id', $user->id)->where('status', 'revoked')->count());
        $this->assertFalse((bool) $itemA->fresh()->download_access);
        $this->assertFalse((bool) $itemB->fresh()->download_access);
        $this->assertSame('refunded', $order->fresh()->payment_status);
    }

    public function test_full_refund_with_discount_reconciles_item_allocations_above_paid_amount(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['price' => 1000000]);
        Discount::create([
            'code' => 'TENOFF', 'type' => 'percent', 'value' => 10, 'is_active' => true,
            'starts_at' => now()->subDay(), 'expires_at' => now()->addDay(), 'max_uses' => 10,
        ]);
        $order = $this->paidOrder($user, [['product' => $product]], ['discount' => 'TENOFF']);
        $this->assertSame(900000, (int) $order->total);
        $item = $order->items->firstOrFail();
        $license = License::where('order_item_id', $item->id)->firstOrFail();

        $refund = app(RefundService::class)->completeRefund($order, 900000, 'RF-DISCOUNT', $admin->id);

        $this->assertSame(900000, (int) $refund->amount);
        $this->assertSame(1000000, (int) RefundItem::where('refund_id', $refund->id)->sum('amount'));
        $this->assertSame('revoked', $license->fresh()->status);
        $this->assertSame('refunded', $order->fresh()->payment_status);
    }

    public function test_full_refund_with_shipping_includes_non_item_adjustment(): void
    {
        config(['nexora.shipping.flat_rate' => 50000, 'nexora.shipping.free_shipping_enabled' => false]);
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['price' => 200000, 'type' => 'hardware', 'track_stock' => false]);
        $order = $this->paidOrder($user, [['product' => $product]]);
        $this->assertSame(250000, (int) $order->total);

        $refund = app(RefundService::class)->completeRefund($order, 250000, 'RF-SHIPPING', $admin->id);

        $this->assertSame(250000, (int) $refund->amount);
        $this->assertSame(200000, (int) RefundItem::where('refund_id', $refund->id)->sum('amount'));
        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertSame('refunded', Payment::where('order_id', $order->id)->where('status', 'refunded')->firstOrFail()->status);
    }

    public function test_full_refund_of_mixed_physical_and_digital_order_revokes_only_digital_entitlements(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $digital = $this->makeProduct(['name' => 'نرم‌افزار', 'price' => 300000, 'type' => 'software']);
        $physical = $this->makeProduct(['name' => 'سخت‌افزار', 'price' => 500000, 'type' => 'hardware', 'track_stock' => false]);
        $order = $this->paidOrder($user, [['product' => $digital], ['product' => $physical]]);
        $digitalItem = $order->items->firstWhere('product_id', $digital->id);
        $physicalItem = $order->items->firstWhere('product_id', $physical->id);
        $license = License::where('order_item_id', $digitalItem->id)->firstOrFail();
        $this->assertFalse((bool) $physicalItem->download_access);

        app(RefundService::class)->completeRefund($order, 800000, 'RF-MIXED', $admin->id);

        $this->assertSame('revoked', $license->fresh()->status);
        $this->assertFalse((bool) $digitalItem->fresh()->download_access);
        $this->assertFalse((bool) $physicalItem->fresh()->download_access);
        $this->assertSame('refunded', $order->fresh()->payment_status);
    }

    public function test_multiple_partial_refunds_then_full_refund_reconciles_remaining_units(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['price' => 100000]);
        $order = $this->paidOrder($user, [['product' => $product, 'quantity' => 3]]);
        $item = $order->items->firstOrFail();
        $service = app(RefundService::class);

        $service->completeRefund($order, 100000, 'RF-Q1', $admin->id, null, null, null, [
            ['order_item_id' => $item->id, 'quantity' => 1, 'amount' => 100000],
        ]);
        $service->completeRefund($order->fresh(), 100000, 'RF-Q2', $admin->id, null, null, null, [
            ['order_item_id' => $item->id, 'quantity' => 1, 'amount' => 100000],
        ]);
        $this->assertSame(1, License::where('order_item_id', $item->id)->where('status', 'active')->count());

        $service->completeRefund($order->fresh(), 100000, 'RF-Q3', $admin->id, null, null, null, [
            ['order_item_id' => $item->id, 'quantity' => 1, 'amount' => 100000],
        ]);

        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertSame(3, License::where('order_item_id', $item->id)->where('status', 'revoked')->count());
        $this->assertFalse((bool) $item->fresh()->download_access);
        $this->assertSame(3, (int) RefundItem::where('order_item_id', $item->id)->sum('quantity'));
        $this->assertSame(300000, (int) Refund::where('order_id', $order->id)->sum('amount'));
    }

    public function test_duplicate_refund_item_entries_are_rejected_by_aggregate_quantity(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['price' => 400000]);
        $order = $this->paidOrder($user, [['product' => $product]]);
        $item = $order->items->firstOrFail();

        try {
            app(RefundService::class)->completeRefund($order, 400000, 'RF-DUP-ENTRIES', $admin->id, null, null, null, [
                ['order_item_id' => $item->id, 'quantity' => 1, 'amount' => 200000],
                ['order_item_id' => $item->id, 'quantity' => 1, 'amount' => 200000],
            ]);
            $this->fail('Expected duplicate refund item entries to be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('بیشتر', $e->getMessage());
        }
        $this->assertSame(0, Refund::count());
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('active', License::where('order_item_id', $item->id)->firstOrFail()->status);
    }

    public function test_refund_line_cannot_exceed_remaining_refundable_value(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['price' => 200000]);
        $order = $this->paidOrder($user, [['product' => $product, 'quantity' => 2]]);
        $item = $order->items->firstOrFail();
        $service = app(RefundService::class);
        $service->completeRefund($order, 200000, 'RF-REMAIN-1', $admin->id, null, null, null, [
            ['order_item_id' => $item->id, 'quantity' => 1, 'amount' => 200000],
        ]);

        try {
            $service->completeRefund($order->fresh(), 100000, 'RF-REMAIN-2', $admin->id, null, null, null, [
                ['order_item_id' => $item->id, 'quantity' => 1, 'amount' => 300000],
            ]);
            $this->fail('Expected line amount above remaining value to be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('ارزش', $e->getMessage());
        }
        $this->assertSame(1, Refund::where('order_id', $order->id)->count());
        $this->assertSame('partially_refunded', $order->fresh()->payment_status);
    }

    public function test_refund_rejects_duplicate_reference_nonpositive_amount_and_unpaid_order(): void
    {
        $user = $this->makeUser();
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['price' => 400000]);
        $order = $this->paidOrder($user, [['product' => $product]]);
        $service = app(RefundService::class);
        $service->completeRefund($order, 100000, 'RF-SAME-REF', $admin->id);

        try {
            $service->completeRefund($order->fresh(), 100000, 'RF-SAME-REF', $admin->id);
            $this->fail('Expected duplicate refund reference to be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('مرجع', $e->getMessage());
        }

        $this->expectException(\RuntimeException::class);
        $service->completeRefund($order->fresh(), 0, 'RF-ZERO', $admin->id);
    }

    public function test_admin_refund_and_return_forms_apply_item_level_selection(): void
    {
        $admin = $this->makeUser('super_admin');
        $user = $this->makeUser();
        $a = $this->makeProduct(['name' => 'الف', 'price' => 300000]);
        $b = $this->makeProduct(['name' => 'ب', 'price' => 700000]);
        $order = $this->paidOrder($user, [['product' => $a], ['product' => $b]]);
        $itemA = $order->items->firstWhere('product_id', $a->id);
        $itemB = $order->items->firstWhere('product_id', $b->id);
        $licenseA = License::where('order_item_id', $itemA->id)->firstOrFail();
        $licenseB = License::where('order_item_id', $itemB->id)->firstOrFail();

        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('ثبت بازپرداخت')
            ->assertSee('باقی‌مانده قابل بازپرداخت')
            ->assertSee('data-refund-form', false);

        $this->actingAs($admin)->post(route('admin.orders.refund', $order), [
            'refund_amount' => 300000,
            'refund_reference' => 'RF-ADMIN-UI-1',
            'items' => [
                ['order_item_id' => $itemA->id, 'selected' => 1, 'quantity' => 1, 'amount' => 300000],
                ['order_item_id' => $itemB->id, 'selected' => 0, 'quantity' => 1, 'amount' => 700000],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('partially_refunded', $order->fresh()->payment_status);
        $this->assertSame('revoked', $licenseA->fresh()->status);
        $this->assertSame('active', $licenseB->fresh()->status);

        $return = ReturnRequest::create([
            'order_id' => $order->id, 'user_id' => $user->id, 'reason' => 'دلیل بازگشت آزمایشی', 'status' => 'received',
        ]);
        $this->actingAs($admin)->get(route('admin.returns.index'))->assertOk()->assertSee('data-refund-form', false);

        $this->actingAs($admin)->put(route('admin.returns.update', $return), [
            'status' => 'refunded',
            'refund_amount' => 700000,
            'refund_reference' => 'RF-ADMIN-UI-2',
            'items' => [
                ['order_item_id' => $itemA->id, 'selected' => 0, 'quantity' => 1, 'amount' => 300000],
                ['order_item_id' => $itemB->id, 'selected' => 1, 'quantity' => 1, 'amount' => 700000],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertSame('revoked', $licenseB->fresh()->status);
        $this->assertFalse((bool) $itemB->fresh()->download_access);
    }
}
