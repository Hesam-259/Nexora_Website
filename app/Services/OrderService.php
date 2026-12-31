<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Discount;
use App\Models\DiscountReservation;
use App\Models\InventoryReservation;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OrderService
{
    /** Allowed manual order status transitions. Payment/refund states have dedicated flows. */
    private const TRANSITIONS = [
        'pending_confirmation' => ['pending_payment', 'cancelled'],
        'pending_payment' => ['cancelled'],
        'paid' => ['processing'],
        'processing' => ['shipped', 'delivered', 'completed'],
        'shipped' => ['delivered'],
        'delivered' => ['completed', 'refund_requested'],
        'completed' => ['refund_requested'],
        'refund_requested' => ['completed', 'delivered'],
        'cancelled' => [],
        'refunded' => [],
    ];

    public function __construct(
        private CartService $cart,
        private LicenseService $licenses,
        private InventoryService $inventory,
    ) {}

    /**
     * Create an order from the authenticated customer's cart.
     * All prices are recalculated on the server from the database.
     */
    public function createFromCart(User $user, array $data): Order
    {
        $idempotencyKey = isset($data['idempotency_key']) ? trim((string) $data['idempotency_key']) : null;
        $idempotencyKey = $idempotencyKey !== '' ? mb_substr($idempotencyKey, 0, 100) : null;

        if ($idempotencyKey) {
            $existing = Order::where('user_id', $user->id)->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                $this->assertIdempotencyFingerprint($existing, $data);

                return $existing->load(['items', 'invoice']);
            }
        }

        $requestFingerprint = $this->requestFingerprint($data);

        try {
            return DB::transaction(function () use ($user, $data, $idempotencyKey, $requestFingerprint) {
                // Serialize concurrent cart operations for this cart.
                $currentCart = $this->cart->current();
                Cart::whereKey($currentCart->id)->lockForUpdate()->first();

                // Re-check inside the transaction in case of concurrent retries.
                if ($idempotencyKey) {
                    $existing = Order::where('user_id', $user->id)->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                    if ($existing) {
                        $this->assertIdempotencyFingerprint($existing, $data);

                        return $existing->load(['items', 'invoice']);
                    }
                }

                $summary = $this->cart->summary();
                $fingerprint = $this->idempotencyFingerprint($summary, $data);
                $cart = $summary['cart'];

                if ($cart->items->isEmpty()) {
                    throw new \RuntimeException('سبد خرید شما خالی است.');
                }
                if (! empty($summary['issues'])) {
                    throw new \RuntimeException('برخی از محصولات سبد خرید در حال حاضر قابل خرید نیستند. لطفاً سبد خرید را به‌روزرسانی کنید.');
                }

                $lines = [];
                $subtotal = 0;
                $requiresShipping = false;
                foreach ($cart->items as $item) {
                    $product = $item->product;
                    if (! $product || $product->status !== 'published' || ! $product->is_active || ! $product->is_purchasable) {
                        throw new \RuntimeException('یکی از محصولات سبد خرید در حال حاضر قابل خرید نیست.');
                    }
                    $error = null;
                    $price = $this->cart->resolvePrice($product, $item->plan_id, $item->variant_id, $error);
                    if ($price === null) {
                        throw new \RuntimeException($error ?? 'قیمت یکی از محصولات قابل محاسبه نیست.');
                    }
                    $qty = max(1, (int) $item->quantity);
                    $lines[] = ['item' => $item, 'product' => $product, 'price' => $price, 'qty' => $qty];
                    $subtotal += $price * $qty;
                    $requiresShipping = $requiresShipping || $product->requires_shipping;
                }

                if ($requiresShipping && empty($data['shipping_address'])) {
                    throw new \RuntimeException('برای محصولات فیزیکی وارد کردن نشانی ارسال الزامی است.');
                }

                $shipping = $this->cart->shippingFor($requiresShipping);
                if ($shipping['quote_required']) {
                    throw new \RuntimeException('هزینه ارسال هنوز تعیین نشده است. لطفاً برای دریافت پیش‌فاکتور ارسال با پشتیبانی تماس بگیرید.');
                }
                $shippingTotal = (int) $shipping['total'];

                // Lock and validate discount reservation.
                $discount = null;
                $discountTotal = 0;
                if ($summary['discount'] instanceof Discount) {
                    $discount = Discount::whereKey($summary['discount']->id)->lockForUpdate()->first();
                    $reserved = DiscountReservation::where('discount_id', $discount?->id)->where('status', 'reserved')->count();
                    $maxOk = $discount && ($discount->max_uses === null || ((int) $discount->used_count + $reserved) < (int) $discount->max_uses);
                    if (! $discount || ! $maxOk || ! $discount->isValidFor($subtotal)) {
                        throw new \RuntimeException('کد تخفیف معتبر نیست یا سقف استفاده آن تکمیل شده است.');
                    }
                    $discountTotal = $discount->calculate($subtotal);
                }
                $total = max(0, $subtotal - $discountTotal + $shippingTotal);

                $order = Order::create([
                    'order_number' => $this->generateOrderNumber(),
                    'user_id' => $user->id,
                    'status' => $total === 0 ? 'processing' : 'pending_confirmation',
                    'payment_status' => $total === 0 ? 'paid' : 'unpaid',
                    'subtotal' => $subtotal,
                    'discount_total' => $discountTotal,
                    'shipping_total' => $shippingTotal,
                    'shipping_method' => $requiresShipping ? 'standard' : null,
                    'total' => $total,
                    'discount_code' => $discount?->code,
                    'customer_note' => $data['customer_note'] ?? null,
                    'billing_name' => $data['billing_name'] ?? $user->name,
                    'billing_email' => $data['billing_email'] ?? $user->email,
                    'billing_phone' => $data['billing_phone'] ?? $user->phone,
                    'shipping_address' => $requiresShipping ? ($data['shipping_address'] ?? null) : null,
                    'requires_shipping' => $requiresShipping,
                    'idempotency_key' => $idempotencyKey,
                    'idempotency_fingerprint' => $idempotencyKey ? $fingerprint : null,
                    'idempotency_request_fingerprint' => $idempotencyKey ? $requestFingerprint : null,
                    'placed_at' => now(),
                    'paid_at' => $total === 0 ? now() : null,
                ]);

                foreach ($lines as $line) {
                    $product = $line['product'];
                    $item = $line['item'];
                    $orderItem = $order->items()->create([
                        'product_id' => $product->id,
                        'plan_id' => $item->plan_id,
                        'variant_id' => $item->variant_id,
                        'name' => $product->name.($item->plan ? ' — '.$item->plan->name : '').($item->variant ? ' — '.$item->variant->name : ''),
                        'sku' => $item->variant?->sku ?? $product->sku,
                        'type' => $product->type,
                        'unit_price' => $line['price'],
                        'quantity' => $line['qty'],
                        'total' => $line['price'] * $line['qty'],
                        'snapshot' => [
                            'product_name' => $product->name,
                            'plan_name' => $item->plan?->name,
                            'variant_name' => $item->variant?->name,
                            'price_type' => $item->plan?->price_type ?? $product->price_type,
                            'billing_interval' => $item->plan?->billing_interval ?? $product->billing_interval,
                        ],
                    ]);

                    // Reserve stock atomically; this throws when requested quantity exceeds available stock.
                    $variant = $item->variant_id ? ProductVariant::where('product_id', $product->id)->find($item->variant_id) : null;
                    $this->inventory->reserve($order, $product, $variant, $line['qty'], $orderItem->id);
                }

                Invoice::create([
                    'order_id' => $order->id,
                    'user_id' => $user->id,
                    'invoice_number' => 'INV-'.substr($order->order_number, 3),
                    'amount' => $total,
                    'status' => $total === 0 ? 'paid' : 'issued',
                    'issued_at' => now(),
                ]);

                if ($total > 0) {
                    Payment::create([
                        'order_id' => $order->id,
                        'provider' => 'manual',
                        'amount' => $total,
                        'status' => 'pending',
                    ]);
                }

                if ($discount) {
                    DiscountReservation::create([
                        'discount_id' => $discount->id,
                        'order_id' => $order->id,
                        'status' => 'reserved',
                    ]);
                }

                $this->cart->clear();

                if ($total === 0) {
                    $this->settlePaidLocked($order);
                }

                return $order->fresh(['items', 'invoice']);
            });
        } catch (QueryException $e) {
            // Simultaneous requests with the same idempotency key can race past the lock
            // (a lock on a missing row does not serialize inserts). The unique index wins;
            // return the order created by the winning request instead of a 500 error.
            if ($idempotencyKey) {
                $existing = Order::where('user_id', $user->id)->where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    $this->assertIdempotencyFingerprint($existing, $data);

                    return $existing->load(['items', 'invoice']);
                }
            }
            throw $e;
        }
    }

    private function idempotencyFingerprint(array $summary, array $data): string
    {
        $lines = $summary['items']->map(fn ($item) => [
            (int) $item->product_id,
            (int) $item->plan_id,
            (int) $item->variant_id,
            (int) $item->quantity,
            (int) $item->unit_price,
        ])->sortBy(fn ($line) => implode(':', $line))->values()->all();

        $shipping = $data['shipping_address'] ?? null;
        if (is_array($shipping)) {
            ksort($shipping);
        }

        return hash('sha256', json_encode([
            'lines' => $lines,
            'total' => (int) ($summary['total'] ?? 0),
            'billing_name' => (string) ($data['billing_name'] ?? ''),
            'billing_phone' => (string) ($data['billing_phone'] ?? ''),
            'billing_email' => (string) ($data['billing_email'] ?? ''),
            'customer_note' => (string) ($data['customer_note'] ?? ''),
            'shipping' => $shipping,
        ], JSON_UNESCAPED_UNICODE));
    }

    private function requestFingerprint(array $data): string
    {
        $shipping = $data['shipping_address'] ?? null;
        if (is_array($shipping)) {
            ksort($shipping);
        }

        return hash('sha256', json_encode([
            'billing_name' => (string) ($data['billing_name'] ?? ''),
            'billing_phone' => (string) ($data['billing_phone'] ?? ''),
            'billing_email' => (string) ($data['billing_email'] ?? ''),
            'customer_note' => (string) ($data['customer_note'] ?? ''),
            'shipping' => $shipping,
        ], JSON_UNESCAPED_UNICODE));
    }

    private function assertIdempotencyFingerprint(Order $existing, array $data): void
    {
        if ($existing->idempotency_request_fingerprint) {
            if (! hash_equals($existing->idempotency_request_fingerprint, $this->requestFingerprint($data))) {
                throw new \RuntimeException('کلید تکرار سفارش قبلاً برای درخواست متفاوتی استفاده شده است.');
            }
        } elseif (! $existing->idempotency_fingerprint) {
            return;
        }

        $summary = $this->cart->summary();
        if ($summary['items']->isEmpty()) {
            // Retry after the winning request already cleared the cart: request fields matched.
            return;
        }
        $fingerprint = $this->idempotencyFingerprint($summary, $data);
        if (! hash_equals((string) $existing->idempotency_fingerprint, $fingerprint)) {
            throw new \RuntimeException('کلید تکرار سفارش قبلاً برای درخواست متفاوتی استفاده شده است.');
        }
    }

    public function generateOrderNumber(): string
    {
        do {
            $number = 'NX-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }

    private function assertReferenceUnique(string $provider, string $reference, ?int $exceptId = null): void
    {
        $exists = Payment::where('provider', $provider)
            ->where('provider_ref', $reference)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->exists();
        if ($exists) {
            throw new \RuntimeException('این شماره مرجع قبلاً برای پرداخت دیگری ثبت شده است.');
        }
    }

    /**
     * Mark an order as paid ONLY with verified payment evidence (a manual bank-transfer
     * reference confirmed by an administrator, or a gateway verification).
     * Uses one canonical payment row per order attempt and is safe to call repeatedly.
     */
    public function markPaid(Order $order, string $provider, string $reference, ?array $payload = null): void
    {
        if (trim($reference) === '') {
            throw new \RuntimeException('شماره پیگیری یا مرجع پرداخت الزامی است.');
        }

        DB::transaction(function () use ($order, $provider, $reference, $payload) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->payment_status === 'paid') {
                return;
            }
            if (in_array($order->payment_status, ['partially_refunded', 'refunded'], true)) {
                throw new \RuntimeException('این سفارش قبلاً بازپرداخت شده است.');
            }
            if (! in_array($order->status, ['pending_confirmation', 'pending_payment'], true)) {
                throw new \RuntimeException('این سفارش در وضعیت قابل پرداخت نیست.');
            }

            // Only reuse an uninitiated placeholder for the same provider. Gateway attempts
            // (which always carry a provider_ref authority) are preserved untouched so a
            // late callback can still be verified and routed to manual reconciliation.
            $payment = Payment::where('order_id', $order->id)
                ->where('status', 'pending')
                ->whereNull('provider_ref')
                ->whereNull('ref_id')
                ->where('provider', $provider)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            $this->assertReferenceUnique($provider, $reference, $payment?->id);

            if ($payment) {
                $payment->update([
                    'provider' => $provider,
                    'provider_ref' => $reference,
                    'ref_id' => $reference,
                    'amount' => $order->total,
                    'status' => 'verified',
                    'payload' => $payload,
                    'verified_at' => now(),
                    'settlement_error' => null,
                ]);
            } else {
                $payment = Payment::create([
                    'order_id' => $order->id,
                    'provider' => $provider,
                    'provider_ref' => $reference,
                    'ref_id' => $reference,
                    'amount' => $order->total,
                    'status' => 'verified',
                    'payload' => $payload,
                    'verified_at' => now(),
                ]);
            }
            // Cancel only unused placeholders; pending gateway attempts stay identifiable.
            Payment::where('order_id', $order->id)->where('id', '!=', $payment->id)
                ->where('status', 'pending')->whereNull('provider_ref')->whereNull('ref_id')
                ->update(['status' => 'cancelled']);

            $order->update([
                'payment_status' => 'paid',
                'paid_at' => now(),
            ]);
            $this->settlePaidLocked($order);
        });
    }

    /**
     * Complete settlement for a payment whose gateway verification is already stored on the
     * canonical payment row (status verified_pending_settlement). If settlement fails, the
     * transaction rolls back and the verified evidence remains recoverable for retry.
     */
    public function settleVerifiedPayment(Order $order, int $paymentId, string $reference, ?array $payload = null): void
    {
        $reviewMessage = null;

        try {
            DB::transaction(function () use ($order, $paymentId, $reference, $payload, &$reviewMessage) {
                $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                $payment = Payment::whereKey($paymentId)->where('order_id', $order->id)->lockForUpdate()->firstOrFail();

                if (! in_array($payment->status, ['verified_pending_settlement', 'verified', 'refunded', 'duplicate_charge', 'manual_review'], true)) {
                    throw new \RuntimeException('شواهد تأیید پرداخت برای این تراکنش معتبر نیست.');
                }

                // Idempotent repeat for the canonical verified payment of an already settled order.
                if (in_array($order->payment_status, ['paid', 'partially_refunded', 'refunded'], true)) {
                    if ($payment->status === 'verified' && (int) $payment->amount === (int) $order->total) {
                        return;
                    }
                    if ($payment->status === 'refunded') {
                        return;
                    }
                    if (in_array($payment->status, ['duplicate_charge', 'manual_review'], true)) {
                        $reviewMessage = 'این پرداخت قبلاً برای بررسی دستی ثبت شده است؛ وضعیت آن را از صفحه سفارش بررسی کنید.';

                        return;
                    }
                    // Additional successful charge for an order that is already settled:
                    // keep it in a terminal manual-review state so reconciliation stops retrying it.
                    $payment->update([
                        'status' => 'duplicate_charge',
                        'settlement_error' => 'duplicate_payment_for_paid_order',
                    ]);
                    $reviewMessage = 'این سفارش قبلاً پرداخت شده است؛ پرداخت اضافی برای بررسی و بازپرداخت دستی ثبت شد.';

                    return;
                }

                if ((int) $payment->amount !== (int) $order->total) {
                    $payment->update(['status' => 'manual_review', 'settlement_error' => 'payment_amount_mismatch']);
                    $reviewMessage = 'مبلغ پرداخت با مبلغ سفارش هم‌خوانی ندارد.';

                    return;
                }

                if ($order->status === 'cancelled') {
                    // A verified payment for a cancelled order must not silently mark it paid.
                    $payment->update(['status' => 'manual_review', 'settlement_error' => 'order_cancelled_before_callback']);
                    $reviewMessage = 'سفارش لغو شده است؛ پرداخت تأییدشده برای بررسی و بازپرداخت دستی ثبت شد.';

                    return;
                }
                if (! in_array($order->status, ['pending_confirmation', 'pending_payment'], true)) {
                    $payment->update(['status' => 'manual_review', 'settlement_error' => 'order_not_payable']);
                    $reviewMessage = 'این سفارش در وضعیت قابل پرداخت نیست؛ پرداخت برای بررسی دستی ثبت شد.';

                    return;
                }

                $payment->update([
                    'status' => 'verified',
                    'ref_id' => $reference,
                    'payload' => $payload ?? $payment->payload,
                    'verified_at' => $payment->verified_at ?? now(),
                    'settlement_error' => null,
                ]);
                // Cancel unused placeholders only; other gateway attempts stay identifiable.
                Payment::where('order_id', $order->id)->where('id', '!=', $payment->id)
                    ->where('status', 'pending')->whereNull('provider_ref')->whereNull('ref_id')
                    ->update(['status' => 'cancelled']);

                $order->update([
                    'payment_status' => 'paid',
                    'paid_at' => now(),
                ]);
                $this->settlePaidLocked($order);
            });
        } catch (\Throwable $e) {
            // Preserve gateway evidence and record why settlement did not commit.
            Payment::whereKey($paymentId)
                ->where('order_id', $order->id)
                ->where('status', 'verified_pending_settlement')
                ->update(['settlement_error' => mb_substr($e->getMessage(), 0, 500)]);
            throw $e;
        }

        if ($reviewMessage !== null) {
            throw new \RuntimeException($reviewMessage);
        }
    }

    /** Retry settlements for payments verified by a gateway but not yet committed. */
    public function reconcileVerifiedPayments(): array
    {
        $settled = 0;
        $review = 0;
        Payment::where('status', 'verified_pending_settlement')->orderBy('id')->chunkById(200, function ($payments) use (&$settled, &$review) {
            foreach ($payments as $payment) {
                $order = Order::find($payment->order_id);
                if (! $order) {
                    continue;
                }
                try {
                    $this->settleVerifiedPayment($order, $payment->id, (string) ($payment->ref_id ?: $payment->provider_ref), $payment->payload);
                    $settled++;
                } catch (\Throwable $e) {
                    $review++;
                    Log::warning('Payment settlement reconciliation needs review.', [
                        'order_id' => $order->id,
                        'payment_id' => $payment->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        });

        return ['settled' => $settled, 'needs_review' => $review];
    }

    /** Internal: consume reservations, discount, invoice and fulfilment for a paid order. */
    private function settlePaidLocked(Order $order): void
    {
        $order->update([
            'status' => $order->requires_shipping ? 'processing' : 'completed',
            'completed_at' => $order->requires_shipping ? null : now(),
        ]);
        $order->invoice()->update(['status' => 'paid']);
        $this->inventory->commitOrder($order);

        $reservations = DiscountReservation::where('order_id', $order->id)->where('status', 'reserved')->lockForUpdate()->get();
        foreach ($reservations as $reservation) {
            $discount = Discount::whereKey($reservation->discount_id)->lockForUpdate()->first();
            $updated = DiscountReservation::whereKey($reservation->id)->where('status', 'reserved')->update(['status' => 'consumed']);
            if ($updated && $discount) {
                $discount->increment('used_count');
            }
        }

        $this->fulfill($order);
    }

    /** Provision licenses/subscriptions/download access for a paid (or free) order. */
    public function fulfill(Order $order): void
    {
        $order->loadMissing('items.product', 'items.plan', 'user');
        foreach ($order->items as $item) {
            $product = $item->product;
            if (! $product || ! in_array($product->type, ['software', 'digital', 'hybrid', 'bundle'], true)) {
                continue;
            }
            $quantity = max(1, (int) $item->quantity);
            $existing = $item->licenses()->count();
            $firstLicense = $item->license_id ? $item->license : null;
            for ($i = $existing; $i < $quantity; $i++) {
                $license = $this->licenses->createForOrderItem($item, $order->user);
                if ($license) {
                    $firstLicense ??= $license;
                    $this->licenses->ensureSubscription($item, $order->user, $license, $order);
                }
            }
            if ($firstLicense) {
                $item->update(['license_id' => $firstLicense->id, 'download_access' => true]);
            }
        }
        if ($order->status === 'pending_payment' || $order->status === 'pending_confirmation') {
            $order->update(['status' => $order->requires_shipping ? 'processing' : 'completed']);
        }
        UserNotification::send(
            $order->user_id,
            'سفارش '.$order->order_number.' ثبت شد',
            $order->payment_status === 'paid' ? 'سفارش شما پرداخت و پردازش شد. فاکتور و لایسنس‌ها در پنل شما قابل مشاهده است.' : 'سفارش شما ثبت شد و در انتظار تأیید است.',
            route('dashboard.orders.show', $order->id),
            'order'
        );
    }

    /** Validated manual status transition. */
    public function transition(Order $order, string $to, ?string $adminNote = null, ?int $userId = null): void
    {
        if ($to === 'cancelled') {
            $this->cancel($order, $userId);

            return;
        }
        if (in_array($to, ['paid', 'refunded', 'partially_refunded'], true)) {
            throw new \RuntimeException('این وضعیت فقط از مسیر پرداخت یا بازپرداخت قابل ثبت است.');
        }
        $allowed = self::TRANSITIONS[$order->status] ?? [];
        if (! in_array($to, $allowed, true)) {
            throw new \RuntimeException('تغییر وضعیت از «'.$order->getStatusLabelAttribute().'» به وضعیت انتخاب‌شده مجاز نیست.');
        }
        $update = ['status' => $to];
        if ($adminNote !== null) {
            $update['admin_note'] = $adminNote;
        }
        if ($to === 'completed' && ! $order->completed_at) {
            $update['completed_at'] = now();
        }
        $order->update($update);
    }

    /** Cancel an unpaid order and release its stock and discount reservations. */
    public function cancel(Order $order, ?int $userId = null): void
    {
        DB::transaction(function () use ($order, $userId) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (in_array($order->payment_status, ['paid', 'refunded', 'partially_refunded'], true)) {
                throw new \RuntimeException('سفارش پرداخت‌شده را نمی‌توان لغو کرد؛ از مسیر بازپرداخت استفاده کنید.');
            }
            if (in_array($order->status, ['cancelled', 'completed'], true)) {
                throw new \RuntimeException('این سفارش قابل لغو نیست.');
            }
            if (Payment::where('order_id', $order->id)->where('status', 'verified_pending_settlement')->exists()) {
                throw new \RuntimeException('برای این سفارش پرداخت تأییدشده در انتظار تسویه وجود دارد؛ ابتدا آن را بررسی کنید.');
            }
            $this->inventory->releaseOrder($order, $userId);
            DiscountReservation::where('order_id', $order->id)->where('status', 'reserved')->update(['status' => 'released']);
            // Preserve gateway attempts (with an authority) so late callbacks can be reconciled.
            Payment::where('order_id', $order->id)->where('status', 'pending')
                ->whereNull('provider_ref')->whereNull('ref_id')->update(['status' => 'cancelled']);
            $order->update(['status' => 'cancelled']);
            $order->invoice()->update(['status' => 'cancelled']);
        });
    }

    /**
     * Release expired stock and discount reservations for abandoned unpaid orders.
     * Discount reservations are expired independently of stock so digital-only orders are
     * handled too. Paid orders are never released: active stock reservations are committed.
     */
    public function releaseExpiredReservations(): int
    {
        $hours = max(1, (int) config('nexora.inventory.discount_reservation_hours', config('nexora.inventory.reservation_hours', 48)));
        $orderIds = collect();

        InventoryReservation::where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(500, function ($rows) use (&$orderIds) {
                $orderIds = $orderIds->merge($rows->pluck('order_id'));
            });

        DiscountReservation::where('status', 'reserved')
            ->where('created_at', '<=', now()->subHours($hours))
            ->orderBy('id')
            ->chunkById(500, function ($rows) use (&$orderIds) {
                $orderIds = $orderIds->merge($rows->pluck('order_id'));
            });

        $released = 0;
        foreach ($orderIds->unique() as $orderId) {
            $order = Order::find($orderId);
            if (! $order) {
                $this->inventory->releaseOrderByOrderId((int) $orderId);
                DiscountReservation::where('order_id', $orderId)->where('status', 'reserved')->update(['status' => 'released', 'updated_at' => now()]);

                continue;
            }

            // Verified gateway payments must never be invalidated by reservation expiration.
            // Keep stock and discount reservations while settlement is pending; escalate stale ones.
            $pendingVerified = Payment::where('order_id', $order->id)->where('status', 'verified_pending_settlement')->get();
            if ($pendingVerified->isNotEmpty()) {
                $timeoutHours = max(1, (int) config('nexora.payments.settlement_timeout_hours', 24));
                $staleBefore = now()->subHours($timeoutHours);
                foreach ($pendingVerified as $pendingPayment) {
                    $verifiedAt = $pendingPayment->verified_at ?? $pendingPayment->updated_at;
                    if ($verifiedAt && $verifiedAt->lessThanOrEqualTo($staleBefore)) {
                        $pendingPayment->update(['settlement_error' => 'settlement_timeout_manual_review']);
                        Log::warning('Verified payment settlement timed out and needs manual review.', [
                            'order_id' => $order->id,
                            'payment_id' => $pendingPayment->id,
                        ]);
                    }
                }

                continue;
            }

            if ($order->payment_status === 'paid') {
                // A paid order must consume its reservation exactly once, never release it.
                $this->inventory->commitOrder($order);
                $this->consumeReservedDiscounts($order);

                continue;
            }
            if (in_array($order->payment_status, ['partially_refunded', 'refunded'], true)) {
                continue;
            }
            if ($order->status === 'cancelled') {
                $this->inventory->releaseOrder($order);
                DiscountReservation::where('order_id', $order->id)->where('status', 'reserved')->update(['status' => 'released']);

                continue;
            }
            if (in_array($order->status, ['completed', 'processing', 'shipped', 'delivered'], true)) {
                continue;
            }

            try {
                $this->cancel($order);
                $released++;
            } catch (\Throwable) {
                // Order changed state concurrently; leave it untouched.
            }
        }

        Log::info('nexora:expire reservations processed.', ['orders' => $released, 'considered' => $orderIds->unique()->count()]);

        return $released;
    }

    private function consumeReservedDiscounts(Order $order): void
    {
        $reservations = DiscountReservation::where('order_id', $order->id)->where('status', 'reserved')->lockForUpdate()->get();
        foreach ($reservations as $reservation) {
            $updated = DiscountReservation::whereKey($reservation->id)->where('status', 'reserved')->update(['status' => 'consumed']);
            if ($updated) {
                Discount::whereKey($reservation->discount_id)->lockForUpdate()->first()?->increment('used_count');
            }
        }
    }
}
