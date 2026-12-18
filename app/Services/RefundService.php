<?php

namespace App\Services;

use App\Models\License;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;

/**
 * All refund state changes go through this service.
 * An order is never marked refunded without a persisted refund record and confirmation evidence.
 */
class RefundService
{
    public function __construct(private InventoryService $inventory) {}

    /** Record a confirmed manual refund against an order (optionally linked to a return request). */
    public function completeRefund(Order $order, int $amount, string $reference, int $confirmedBy, ?int $returnRequestId = null, ?string $reason = null, ?string $notes = null): Refund
    {
        if ($order->payment_status !== 'paid') {
            throw new \RuntimeException('فقط سفارش پرداخت‌شده قابل بازپرداخت است.');
        }
        if ($amount <= 0 || $amount > (int) $order->total) {
            throw new \RuntimeException('مبلغ بازپرداخت نامعتبر است.');
        }
        if (trim($reference) === '') {
            throw new \RuntimeException('شماره مرجع بازپرداخت الزامی است.');
        }

        return DB::transaction(function () use ($order, $amount, $reference, $confirmedBy, $returnRequestId, $reason, $notes) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $already = (int) Refund::where('order_id', $order->id)->where('status', 'completed')->sum('amount');
            if ($already + $amount > (int) $order->total) {
                throw new \RuntimeException('جمع بازپرداخت از مبلغ سفارش بیشتر است.');
            }

            $refund = Refund::create([
                'order_id' => $order->id,
                'return_request_id' => $returnRequestId,
                'user_id' => $order->user_id,
                'amount' => $amount,
                'status' => 'completed',
                'reference' => $reference,
                'reason' => $reason,
                'confirmed_by' => $confirmedBy,
                'confirmed_at' => now(),
                'notes' => $notes,
            ]);

            $totalRefunded = $already + $amount;
            $partial = $totalRefunded < (int) $order->total;
            $order->update([
                'payment_status' => $partial ? 'partially_refunded' : 'refunded',
                'status' => $partial ? 'partially_refunded' : 'refunded',
            ]);

            // Mark the verified payment as refunded when the order is fully refunded.
            if (! $partial) {
                Payment::where('order_id', $order->id)->where('status', 'verified')->update(['status' => 'refunded']);
            }

            // Revoke digital entitlements for this order. Historical records stay intact.
            $this->revokeDigitalEntitlements($order);

            if ($returnRequestId) {
                ReturnRequest::whereKey($returnRequestId)->update(['status' => 'refunded', 'refund_amount' => $amount]);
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

    public function updateReturnStatus(ReturnRequest $return, string $status, ?string $adminNote, ?int $confirmedBy, ?int $refundAmount = null, ?string $refundReference = null): void
    {
        $allowed = ['requested', 'approved', 'rejected', 'received', 'refund_awaiting', 'refunded'];
        if (! in_array($status, $allowed, true)) {
            throw new \InvalidArgumentException('وضعیت بازگشت نامعتبر است.');
        }
        if ($status === 'refunded') {
            if (! $refundAmount || trim((string) $refundReference) === '') {
                throw new \RuntimeException('برای ثبت بازپرداخت، مبلغ و شماره مرجع بازپرداخت الزامی است.');
            }
            $this->completeRefund($return->order, (int) $refundAmount, (string) $refundReference, (int) $confirmedBy, $return->id, $return->reason, $adminNote);
            ReturnRequest::whereKey($return->id)->update(['admin_note' => $adminNote]);
        } else {
            $return->update(array_filter([
                'status' => $status,
                'admin_note' => $adminNote,
            ], fn ($v) => $v !== null));
        }
    }

    private function revokeDigitalEntitlements(Order $order): void
    {
        License::whereIn('order_item_id', $order->items()->pluck('id'))
            ->get()
            ->each(function (License $license) {
                $license->update(['status' => 'revoked']);
                $license->activations()->whereNull('deactivated_at')->update(['deactivated_at' => now()]);
                $license->subscriptions()->update(['status' => 'cancelled']);
            });
    }
}
