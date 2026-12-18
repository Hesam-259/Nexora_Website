<?php

namespace App\Services;

use App\Models\Discount;
use App\Models\DiscountReservation;
use App\Models\InventoryReservation;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;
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
        'partially_refunded' => [],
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
                return $existing->load(['items', 'invoice']);
            }
        }

        return DB::transaction(function () use ($user, $data, $idempotencyKey) {
            // Re-check inside the transaction in case of concurrent retries.
            if ($idempotencyKey) {
                $existing = Order::where('user_id', $user->id)->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                if ($existing) {
                    return $existing->load(['items', 'invoice']);
                }
            }

            $summary = $this->cart->summary();
            $cart = $summary['cart'];

            if ($cart->items->isEmpty()) {
                throw new \RuntimeException('سبد خرید شما خالی است.');
            }

            $lines = [];
            $subtotal = 0;
            $requiresShipping = false;
            foreach ($cart->items as $item) {
                $product = $item->product;
                if (! $product || $product->status !== 'published' || ! $product->is_active) {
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
                $this->settlePaid($order);
            }

            return $order->fresh(['items', 'invoice']);
        });
    }

    public function generateOrderNumber(): string
    {
        do {
            $number = 'NX-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }

    /**
     * Mark an order as paid ONLY with verified payment evidence (a gateway verification
     * or a manual bank-transfer reference confirmed by an administrator).
     * Safe to call repeatedly: an already-paid order is returned unchanged.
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
            if (! in_array($order->status, ['pending_confirmation', 'pending_payment'], true)) {
                throw new \RuntimeException('این سفارش در وضعیت قابل پرداخت نیست.');
            }
            Payment::create([
                'order_id' => $order->id,
                'provider' => $provider,
                'provider_ref' => $reference,
                'amount' => $order->total,
                'status' => 'verified',
                'payload' => $payload,
                'verified_at' => now(),
            ]);
            Payment::where('order_id', $order->id)->where('status', 'pending')->update(['status' => 'cancelled']);

            $order->update([
                'payment_status' => 'paid',
                'paid_at' => now(),
            ]);
            $this->settlePaid($order);
        });
    }

    /** Internal: consume reservations, discount, invoice and fulfilment for a paid order. */
    private function settlePaid(Order $order): void
    {
        $order->update([
            'status' => $order->requires_shipping ? 'processing' : 'completed',
            'completed_at' => $order->requires_shipping ? null : now(),
        ]);
        $order->invoice()->update(['status' => 'paid']);
        $this->inventory->commitOrder($order);

        DiscountReservation::where('order_id', $order->id)->where('status', 'reserved')->get()->each(function (DiscountReservation $reservation) {
            $discount = Discount::whereKey($reservation->discount_id)->lockForUpdate()->first();
            if ($discount) {
                $discount->increment('used_count');
            }
            $reservation->update(['status' => 'consumed']);
        });

        $this->fulfill($order);
    }

    /** Provision licenses/subscriptions/download access for a paid (or free) order. */
    public function fulfill(Order $order): void
    {
        $order->loadMissing('items.product', 'items.plan', 'user');
        foreach ($order->items as $item) {
            $product = $item->product;
            if (! $product || ! in_array($product->type, ['software', 'digital', 'hybrid', 'bundle'])) {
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
            $this->inventory->releaseOrder($order, $userId);
            DiscountReservation::where('order_id', $order->id)->where('status', 'reserved')->update(['status' => 'released']);
            Payment::where('order_id', $order->id)->where('status', 'pending')->update(['status' => 'cancelled']);
            $order->update(['status' => 'cancelled']);
            $order->invoice()->update(['status' => 'cancelled']);
        });
    }

    /** Release expired stock/discount reservations for unpaid orders. */
    public function releaseExpiredReservations(): int
    {
        $count = 0;
        $orderIds = InventoryReservation::where('status', 'active')->whereNotNull('expires_at')->where('expires_at', '<=', now())->pluck('order_id')->unique();
        foreach ($orderIds as $orderId) {
            $order = Order::find($orderId);
            if ($order && ! in_array($order->payment_status, ['paid', 'refunded', 'partially_refunded'], true) && ! in_array($order->status, ['cancelled', 'completed'], true)) {
                try {
                    $this->cancel($order);
                    $count++;
                } catch (\Throwable) {
                    // Ignore orders already in a terminal state.
                }
            } else {
                $this->inventory->releaseOrder($order);
            }
        }

        return $count;
    }
}
