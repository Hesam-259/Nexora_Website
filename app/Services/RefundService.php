<?php

namespace App\Services;

use App\Models\License;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundItem;
use App\Models\ReturnRequest;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;

/**
 * All refund state changes go through this service.
 * An order is never marked refunded without a persisted refund record and confirmation evidence.
 * Refunds are accounted per order item and only entitlements of refunded units are revoked.
 */
class RefundService
{
    public function __construct(private InventoryService $inventory) {}

    /**
     * Record a confirmed manual refund against an order.
     *
     * @param  array<int, array{order_item_id: int, quantity: int, amount?: int|null}>  $items
     */
    public function completeRefund(Order $order, int $amount, string $reference, int $confirmedBy, ?int $returnRequestId = null, ?string $reason = null, ?string $notes = null, array $items = []): Refund
    {
        if ($amount <= 0) {
            throw new \RuntimeException('مبلغ بازپرداخت نامعتبر است.');
        }
        if (trim($reference) === '') {
            throw new \RuntimeException('شماره مرجع بازپرداخت الزامی است.');
        }

        return DB::transaction(function () use ($order, $amount, $reference, $confirmedBy, $returnRequestId, $reason, $notes, $items) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($order->payment_status, ['paid', 'partially_refunded'], true)) {
                throw new \RuntimeException('فقط سفارش پرداخت‌شده قابل بازپرداخت است.');
            }

            if (Refund::where('order_id', $order->id)->where('reference', trim($reference))->exists()) {
                throw new \RuntimeException('این شماره مرجع بازپرداخت قبلاً برای این سفارش ثبت شده است.');
            }

            $paid = (int) Payment::where('order_id', $order->id)->whereIn('status', ['verified', 'refunded'])->sum('amount');
            if ($paid <= 0) {
                $paid = (int) $order->total;
            }
            $already = (int) Refund::where('order_id', $order->id)->where('status', 'completed')->sum('amount');
            if ($already + $amount > $paid) {
                throw new \RuntimeException('جمع بازپرداخت از مبلغ پرداخت‌شده بیشتر است.');
            }

            $return = null;
            if ($returnRequestId) {
                $return = ReturnRequest::whereKey($returnRequestId)->where('order_id', $order->id)->lockForUpdate()->first();
                if (! $return) {
                    throw new \RuntimeException('درخواست بازگشت به این سفارش تعلق ندارد.');
                }
                if ($return->status === 'refunded') {
                    throw new \RuntimeException('این درخواست بازگشت قبلاً بازپرداخت شده است.');
                }
            }

            $remaining = $paid - $already;
            $isFullRefund = $amount === $remaining;
            $lines = $this->resolveRefundLines($order, $items, $isFullRefund, $amount);

            $refund = Refund::create([
                'order_id' => $order->id,
                'return_request_id' => $returnRequestId,
                'user_id' => $order->user_id,
                'amount' => $amount,
                'status' => 'completed',
                'reference' => trim($reference),
                'reason' => $reason,
                'confirmed_by' => $confirmedBy,
                'confirmed_at' => now(),
                'notes' => $notes,
            ]);

            foreach ($lines as $line) {
                RefundItem::create([
                    'refund_id' => $refund->id,
                    'order_item_id' => $line['order_item']->id,
                    'quantity' => $line['quantity'],
                    'amount' => $line['amount'],
                ]);
            }

            $totalRefunded = $already + $amount;
            $partial = $totalRefunded < $paid;
            $order->update([
                'payment_status' => $partial ? 'partially_refunded' : 'refunded',
                'status' => $partial ? 'partially_refunded' : 'refunded',
            ]);

            // Mark the verified payment as refunded when the order is fully refunded.
            if (! $partial) {
                Payment::where('order_id', $order->id)->where('status', 'verified')->update(['status' => 'refunded']);
            }

            // Revoke entitlements only for the units that were actually refunded.
            $this->revokeRefundedEntitlements($lines);

            if ($return) {
                $return->update(['status' => 'refunded', 'refund_amount' => $amount]);
            }

            UserNotification::send(
                $order->user_id,
                'بازپرداخت سفارش '.$order->order_number,
                'مبلغ '.toman($amount).' به‌عنوان بازپرداخت ثبت شد. مرجع: '.$reference,
                route('dashboard.orders.show', $order->id),
                'order'
            );

            return $refund;
        });
    }

    /**
     * Resolve and validate refund item allocations.
     *
     * Duplicate order_item_id entries are aggregated; aggregate quantity and amount are validated
     * against the remaining refundable units and value. When the financial refund is complete,
     * every remaining refundable unit of every order item is added to the allocation so no
     * purchased entitlement stays active after a full refund.
     *
     * @return array<int, array{order_item: OrderItem, quantity: int, amount: int}>
     */
    private function resolveRefundLines(Order $order, array $items, bool $isFullRefund, int $amount): array
    {
        $orderItems = OrderItem::where('order_id', $order->id)->lockForUpdate()->get()->keyBy('id');
        $priorQuantities = $this->refundedQuantities($orderItems->keys()->all());
        $priorAmounts = $this->refundedAmounts($orderItems->keys()->all());
        $map = [];

        foreach ($items as $entry) {
            $itemId = (int) ($entry['order_item_id'] ?? 0);
            $quantity = (int) ($entry['quantity'] ?? 0);
            $orderItem = $orderItems->get($itemId);
            if (! $orderItem) {
                throw new \RuntimeException('قلم سفارش انتخاب‌شده به این سفارش تعلق ندارد.');
            }
            if ($quantity < 1) {
                throw new \RuntimeException('تعداد بازپرداخت برای قلم سفارش نامعتبر است.');
            }

            $remainingQty = (int) $orderItem->quantity - (int) ($priorQuantities[$itemId] ?? 0);
            $remainingValue = max(0, (int) $orderItem->total - (int) ($priorAmounts[$itemId] ?? 0));
            if ($quantity > $remainingQty) {
                throw new \RuntimeException('تعداد بازپرداخت از تعداد باقی‌مانده قابل بازپرداخت بیشتر است.');
            }

            $hasAmount = array_key_exists('amount', $entry) && $entry['amount'] !== null && $entry['amount'] !== '';
            $lineAmount = $hasAmount
                ? (int) $entry['amount']
                : (int) floor($remainingValue * $quantity / max(1, $remainingQty));
            if ($lineAmount < 0) {
                throw new \RuntimeException('مبلغ قلم بازپرداخت نامعتبر است.');
            }

            if (! isset($map[$itemId])) {
                $map[$itemId] = ['quantity' => 0, 'amount' => 0];
            }
            $map[$itemId]['quantity'] += $quantity;
            $map[$itemId]['amount'] += $lineAmount;
        }

        // Validate aggregated totals (catches duplicate entries for the same order item).
        foreach ($map as $itemId => $line) {
            $orderItem = $orderItems->get($itemId);
            $remainingQty = (int) $orderItem->quantity - (int) ($priorQuantities[$itemId] ?? 0);
            $remainingValue = max(0, (int) $orderItem->total - (int) ($priorAmounts[$itemId] ?? 0));
            if ($line['quantity'] > $remainingQty) {
                throw new \RuntimeException('تعداد بازپرداخت از تعداد باقی‌مانده قابل بازپرداخت بیشتر است.');
            }
            if ($line['amount'] > $remainingValue) {
                throw new \RuntimeException('مبلغ قلم بازپرداخت از ارزش باقی‌مانده آن بیشتر است.');
            }
        }

        if ($isFullRefund) {
            // A complete financial refund must reconcile every remaining refundable unit.
            foreach ($orderItems as $itemId => $orderItem) {
                $coveredQty = (int) ($map[$itemId]['quantity'] ?? 0);
                $coveredAmount = (int) ($map[$itemId]['amount'] ?? 0);
                $remainingQty = (int) $orderItem->quantity - (int) ($priorQuantities[$itemId] ?? 0) - $coveredQty;
                if ($remainingQty <= 0) {
                    continue;
                }
                $remainingValue = max(0, (int) $orderItem->total - (int) ($priorAmounts[$itemId] ?? 0) - $coveredAmount);
                $map[$itemId] = [
                    'quantity' => $coveredQty + $remainingQty,
                    'amount' => $coveredAmount + $remainingValue,
                ];
            }
        }

        $lines = [];
        foreach ($map as $itemId => $line) {
            if ($line['quantity'] <= 0) {
                continue;
            }
            $lines[] = [
                'order_item' => $orderItems->get($itemId),
                'quantity' => (int) $line['quantity'],
                'amount' => (int) $line['amount'],
            ];
        }

        // For a partial financial refund, item allocations cannot exceed the refunded amount.
        // For a full refund, order-level discounts/shipping reconcile the difference.
        if (! $isFullRefund) {
            $sum = array_sum(array_column($lines, 'amount'));
            if ($sum > $amount) {
                throw new \RuntimeException('جمع مبلغ اقلام بازپرداخت از مبلغ کل بازپرداخت بیشتر است.');
            }
        }

        return $lines;
    }

    /** @param array<int, int|string> $orderItemIds @return array<int, int> */
    private function refundedQuantities(array $orderItemIds): array
    {
        return RefundItem::whereIn('order_item_id', $orderItemIds)
            ->whereHas('refund', fn ($q) => $q->where('status', 'completed'))
            ->selectRaw('order_item_id, SUM(quantity) as total')
            ->groupBy('order_item_id')
            ->pluck('total', 'order_item_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    /** @param array<int, int|string> $orderItemIds @return array<int, int> */
    private function refundedAmounts(array $orderItemIds): array
    {
        return RefundItem::whereIn('order_item_id', $orderItemIds)
            ->whereHas('refund', fn ($q) => $q->where('status', 'completed'))
            ->selectRaw('order_item_id, SUM(amount) as total')
            ->groupBy('order_item_id')
            ->pluck('total', 'order_item_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    private function refundedQuantity(int $orderItemId): int
    {
        return (int) RefundItem::where('order_item_id', $orderItemId)
            ->whereHas('refund', fn ($q) => $q->where('status', 'completed'))
            ->sum('quantity');
    }

    /**
     * Revoke licenses, device activations and subscriptions only for refunded units.
     *
     * @param  array<int, array{order_item: OrderItem, quantity: int, amount: int}>  $lines
     */
    private function revokeRefundedEntitlements(array $lines): void
    {
        foreach ($lines as $line) {
            /** @var OrderItem $orderItem */
            $orderItem = $line['order_item'];
            $refundedQty = $this->refundedQuantity($orderItem->id);
            $fullyRefunded = $refundedQty >= (int) $orderItem->quantity;
            $licenses = License::where('order_item_id', $orderItem->id)->where('status', '!=', 'revoked')->orderBy('id')->get();
            $toRevoke = $fullyRefunded ? $licenses : $licenses->take((int) $line['quantity']);
            foreach ($toRevoke as $license) {
                /** @var License $license */
                $license->update(['status' => 'revoked']);
                $license->activations()->whereNull('deactivated_at')->update(['deactivated_at' => now()]);
                $license->subscriptions()->where('status', '!=', 'cancelled')->update(['status' => 'cancelled']);
            }
            if ($fullyRefunded) {
                $orderItem->update(['download_access' => false]);
            }
        }
    }

    /**
     * @param  array<int, array{order_item_id: int, quantity: int, amount?: int|null}>  $items
     */
    public function updateReturnStatus(ReturnRequest $return, string $status, ?string $adminNote, ?int $confirmedBy, ?int $refundAmount = null, ?string $refundReference = null, array $items = []): void
    {
        $allowed = ['requested', 'approved', 'rejected', 'received', 'refund_awaiting', 'refunded'];
        if (! in_array($status, $allowed, true)) {
            throw new \InvalidArgumentException('وضعیت بازگشت نامعتبر است.');
        }
        if ($status === 'refunded') {
            if (! $refundAmount || trim((string) $refundReference) === '') {
                throw new \RuntimeException('برای ثبت بازپرداخت، مبلغ و شماره مرجع بازپرداخت الزامی است.');
            }
            $this->completeRefund($return->order, (int) $refundAmount, (string) $refundReference, (int) $confirmedBy, $return->id, $return->reason, $adminNote, $items);
            ReturnRequest::whereKey($return->id)->update(['admin_note' => $adminNote]);
        } else {
            $return->update(array_filter([
                'status' => $status,
                'admin_note' => $adminNote,
            ], fn ($v) => $v !== null));
        }
    }
}
