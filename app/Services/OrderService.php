<?php

namespace App\Services;

use App\Models\Discount;
use App\Models\InventoryMovement;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(
        private CartService $cart,
        private LicenseService $licenses,
    ) {}

    /**
     * Create an order from the authenticated customer's cart.
     * All prices are recalculated on the server from the database.
     */
    public function createFromCart(User $user, array $data): Order
    {
        $summary = $this->cart->summary();
        $cart = $summary['cart'];

        if ($cart->items->isEmpty()) {
            throw new \RuntimeException('سبد خرید شما خالی است.');
        }
        $this->cart->current(); // ensure loaded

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

        $discountTotal = 0;
        $discount = $summary['discount'];
        if ($discount && $discount->isValidFor($subtotal)) {
            $discountTotal = $discount->calculate($subtotal);
        }
        $shippingTotal = 0;
        $total = max(0, $subtotal - $discountTotal + $shippingTotal);

        if ($requiresShipping && empty($data['shipping_address'])) {
            throw new \RuntimeException('برای محصولات فیزیکی وارد کردن نشانی ارسال الزامی است.');
        }

        return DB::transaction(function () use ($user, $data, $lines, $subtotal, $discountTotal, $shippingTotal, $total, $discount, $requiresShipping) {
            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user->id,
                'status' => $total === 0 ? 'processing' : 'pending_confirmation',
                'payment_status' => $total === 0 ? 'paid' : 'unpaid',
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'shipping_total' => $shippingTotal,
                'total' => $total,
                'discount_code' => $discount?->code,
                'customer_note' => $data['customer_note'] ?? null,
                'billing_name' => $data['billing_name'] ?? $user->name,
                'billing_email' => $data['billing_email'] ?? $user->email,
                'billing_phone' => $data['billing_phone'] ?? $user->phone,
                'shipping_address' => $requiresShipping ? ($data['shipping_address'] ?? null) : null,
                'requires_shipping' => $requiresShipping,
                'placed_at' => now(),
                'paid_at' => $total === 0 ? now() : null,
            ]);

            foreach ($lines as $line) {
                $product = $line['product'];
                $item = $line['item'];
                $order->items()->create([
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
                if ($product->track_stock) {
                    $product->decrement('stock_quantity', $line['qty']);
                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'variant_id' => $item->variant_id,
                        'type' => 'out',
                        'quantity' => $line['qty'],
                        'reason' => 'سفارش '.$order->order_number,
                        'reference' => $order->order_number,
                        'user_id' => $user->id,
                    ]);
                }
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
                Discount::whereKey($discount->id)->increment('used_count');
            }

            $this->cart->clear();

            if ($total === 0) {
                $this->fulfill($order);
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
     */
    public function markPaid(Order $order, string $provider, string $reference, ?array $payload = null): void
    {
        if ($order->payment_status === 'paid') {
            throw new \RuntimeException('این سفارش قبلاً پرداخت‌شده ثبت شده است.');
        }
        if (trim($reference) === '') {
            throw new \RuntimeException('شماره پیگیری یا مرجع پرداخت الزامی است.');
        }

        DB::transaction(function () use ($order, $provider, $reference, $payload) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->payment_status === 'paid') {
                return;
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
                'status' => $order->requires_shipping ? 'processing' : 'completed',
                'completed_at' => $order->requires_shipping ? null : now(),
            ]);
            $order->invoice()->update(['status' => 'paid']);

            $this->fulfill($order);
        });
    }

    /** Provision licenses/subscriptions/download access for a paid (or free) order. */
    public function fulfill(Order $order): void
    {
        $order->loadMissing('items.product', 'items.plan', 'user');
        foreach ($order->items as $item) {
            if ($item->license_id) {
                continue;
            }
            $license = $this->licenses->createForOrderItem($item, $order->user);
            if ($license) {
                $item->update(['license_id' => $license->id, 'download_access' => true]);
                $this->licenses->ensureSubscription($item, $order->user, $license, $order);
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
}
