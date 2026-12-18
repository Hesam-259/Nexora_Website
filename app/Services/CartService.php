<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductPlan;
use App\Models\ProductVariant;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CartService
{
    public function __construct(private InventoryService $inventory) {}

    public function current(): Cart
    {
        if (Auth::check()) {
            return $this->firstOrCreateCart(['user_id' => Auth::id()])->load('items.product', 'items.plan', 'items.variant');
        }

        $sid = session('cart_session');
        if (! $sid) {
            $sid = Str::random(40);
            session(['cart_session' => $sid]);
        }

        return $this->firstOrCreateCart(['session_id' => $sid])->load('items.product', 'items.plan', 'items.variant');
    }

    private function firstOrCreateCart(array $attributes): Cart
    {
        try {
            return Cart::firstOrCreate($attributes);
        } catch (QueryException) {
            // Another concurrent request created the same cart (unique index).
            return Cart::where($attributes)->firstOrFail();
        }
    }

    /** Merge the guest cart into the user cart after login. */
    public function mergeOnLogin(int $userId): void
    {
        $sid = session('cart_session');
        if (! $sid) {
            return;
        }
        $guest = Cart::where('session_id', $sid)->first();
        if (! $guest) {
            return;
        }
        $cart = $this->firstOrCreateCart(['user_id' => $userId]);
        foreach ($guest->items as $item) {
            $existing = $cart->items()->where('product_id', $item->product_id)->where('plan_id', $item->plan_id)->whereNull('variant_id')->when($item->variant_id, fn ($q) => $q->orWhere('variant_id', $item->variant_id))->first();
            if ($existing) {
                // Same maximum as normal cart operations.
                $existing->update(['quantity' => min(100, (int) $existing->quantity + (int) $item->quantity)]);
            } else {
                $cart->items()->create($item->only(['product_id', 'plan_id', 'variant_id', 'quantity', 'unit_price']));
            }
        }
        $guest->items()->delete();
        $guest->delete();
        session()->forget('cart_session');
    }

    public function add(Product $product, ?int $planId = null, ?int $variantId = null, int $quantity = 1): array
    {
        if (! $product->is_purchasable || $product->status !== 'published' || ! $product->is_active) {
            return ['ok' => false, 'message' => 'این محصول قابل افزودن به سبد خرید نیست و نیاز به استعلام قیمت دارد.'];
        }
        $quantity = max(1, min(100, $quantity));
        $price = $this->resolvePrice($product, $planId, $variantId, $error);
        if ($price === null) {
            return ['ok' => false, 'message' => $error ?? 'گزینه انتخاب‌شده معتبر نیست.'];
        }

        $cart = $this->current();
        $existing = $cart->items()->where('product_id', $product->id)->where('plan_id', $planId)->where('variant_id', $variantId)->first();
        $newQuantity = $existing ? min(100, (int) $existing->quantity + $quantity) : $quantity;
        if ($product->track_stock) {
            $variant = $variantId ? ProductVariant::where('product_id', $product->id)->find($variantId) : null;
            $available = $this->inventory->available($product, $variant);
            if ($newQuantity > $available) {
                return ['ok' => false, 'message' => 'موجودی کافی نیست. موجودی قابل خرید: '.$available];
            }
        }
        if ($existing) {
            $existing->update(['quantity' => $newQuantity, 'unit_price' => $price]);
        } else {
            $cart->items()->create([
                'product_id' => $product->id,
                'plan_id' => $planId,
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'unit_price' => $price,
            ]);
        }

        return ['ok' => true, 'message' => 'به سبد خرید اضافه شد.'];
    }

    public function updateQuantity(int $itemId, int $quantity): void
    {
        $cart = $this->current();
        $item = $cart->items()->whereKey($itemId)->firstOrFail();
        if ($quantity <= 0) {
            $item->delete();

            return;
        }
        $item->update(['quantity' => min(100, $quantity)]);
    }

    public function remove(int $itemId): void
    {
        $this->current()->items()->whereKey($itemId)->delete();
    }

    public function clear(): void
    {
        $cart = $this->current();
        $cart->items()->delete();
        $cart->delete();
        session()->forget(['cart_session', 'discount_code', 'checkout_idempotency_key']);
    }

    public function clearForUser(int $userId): void
    {
        Cart::where('user_id', $userId)->each(function ($cart) {
            $cart->items()->delete();
            $cart->delete();
        });
    }

    /** Recalculate a purchasable price on the server from DB values. */
    public function resolvePrice(Product $product, ?int $planId, ?int $variantId, ?string &$error = null): ?int
    {
        $price = $product->price_type === 'free' ? 0 : $product->price;
        if ($price === null) {
            $error = 'قیمت این محصول نیاز به استعلام دارد.';

            return null;
        }
        if ($planId) {
            $plan = ProductPlan::where('product_id', $product->id)->where('is_active', true)->find($planId);
            if (! $plan) {
                $error = 'طرح قیمت انتخاب‌شده معتبر نیست.';

                return null;
            }
            if (in_array($plan->price_type, ['custom', 'contact'])) {
                $error = 'این طرح نیاز به استعلام قیمت دارد.';

                return null;
            }
            $price = $plan->price_type === 'free' ? 0 : (int) $plan->price;
        }
        $variant = null;
        if ($variantId) {
            $variant = ProductVariant::where('product_id', $product->id)->where('is_active', true)->find($variantId);
            if (! $variant) {
                $error = 'تنوع انتخاب‌شده معتبر نیست.';

                return null;
            }
            if ($variant->price !== null) {
                $price = (int) $variant->price;
            }
        }
        if ($product->track_stock) {
            // A selected variant owns its stock; the parent quantity is not used for it.
            if ($variantId) {
                if (! $variant || $this->inventory->available($product, $variant) <= 0) {
                    $error = 'این تنوع موجود نیست.';

                    return null;
                }
            } elseif ($this->inventory->available($product, null) <= 0) {
                $error = 'این محصول موجود نیست.';

                return null;
            }
        }

        return (int) $price;
    }

    public function applyDiscount(string $code): array
    {
        $code = strtoupper(trim($code));
        $cart = $this->current();
        $discount = Discount::where('code', $code)->first();
        if (! $discount || ! $discount->isValidFor($cart->subtotal)) {
            return ['ok' => false, 'message' => 'کد تخفیف معتبر نیست یا شرایط استفاده را ندارد.'];
        }
        session(['discount_code' => $discount->code]);

        return ['ok' => true, 'message' => 'کد تخفیف اعمال شد.', 'discount' => $discount->calculate($cart->subtotal)];
    }

    public function removeDiscount(): void
    {
        session()->forget('discount_code');
    }

    /** Shipping cost and whether a manual quote is required. */
    public function shippingFor(bool $requiresShipping): array
    {
        if (! $requiresShipping) {
            return ['total' => 0, 'quote_required' => false];
        }
        if (config('nexora.shipping.free_shipping_enabled', false)) {
            return ['total' => 0, 'quote_required' => false];
        }
        $rate = config('nexora.shipping.flat_rate');
        if ($rate !== null && $rate >= 0) {
            return ['total' => (int) $rate, 'quote_required' => false];
        }

        return ['total' => 0, 'quote_required' => true];
    }

    public function summary(): array
    {
        $cart = $this->current();
        $subtotal = $cart->subtotal;
        $discountTotal = 0;
        $discount = null;
        if ($code = session('discount_code')) {
            $discount = Discount::where('code', $code)->first();
            if ($discount && $discount->isValidFor($subtotal)) {
                $discountTotal = $discount->calculate($subtotal);
            } else {
                session()->forget('discount_code');
                $discount = null;
            }
        }
        $requiresShipping = $cart->items->contains(fn ($item) => $item->product?->requires_shipping);
        $shipping = $this->shippingFor($requiresShipping);

        return [
            'cart' => $cart,
            'items' => $cart->items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'discount_total' => $discountTotal,
            'shipping_total' => $shipping['total'],
            'shipping_quote_required' => $shipping['quote_required'],
            'total' => max(0, $subtotal - $discountTotal + $shipping['total']),
            'requires_shipping' => $requiresShipping,
            'count' => $cart->count,
        ];
    }
}
