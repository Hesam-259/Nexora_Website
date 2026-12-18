<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductPlan;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CartService
{
    public function current(): Cart
    {
        if (Auth::check()) {
            $cart = Cart::firstOrCreate(['user_id' => Auth::id()]);

            return $cart->load('items.product', 'items.plan', 'items.variant');
        }

        $sid = session('cart_session');
        if (! $sid) {
            $sid = Str::random(40);
            session(['cart_session' => $sid]);
        }

        return Cart::firstOrCreate(['session_id' => $sid])->load('items.product', 'items.plan', 'items.variant');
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
        $cart = Cart::firstOrCreate(['user_id' => $userId]);
        foreach ($guest->items as $item) {
            $existing = $cart->items()->where('product_id', $item->product_id)->where('plan_id', $item->plan_id)->where('variant_id', $item->variant_id)->first();
            if ($existing) {
                $existing->increment('quantity', $item->quantity);
            } else {
                $cart->items()->create($item->only(['product_id', 'plan_id', 'variant_id', 'quantity', 'unit_price']));
            }
        }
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
        if ($existing) {
            $existing->update(['quantity' => min(100, $existing->quantity + $quantity), 'unit_price' => $price]);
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
        session()->forget(['cart_session', 'discount_code']);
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
        if ($variantId) {
            $variant = ProductVariant::where('product_id', $product->id)->where('is_active', true)->find($variantId);
            if (! $variant) {
                $error = 'تنوع انتخاب‌شده معتبر نیست.';

                return null;
            }
            if ($variant->price !== null) {
                $price = (int) $variant->price;
            }
            if ($product->track_stock && $variant->stock_quantity <= 0) {
                $error = 'این تنوع موجود نیست.';

                return null;
            }
        }
        if ($product->track_stock && $product->stock_quantity !== null && $product->stock_quantity <= 0) {
            $error = 'این محصول موجود نیست.';

            return null;
        }

        return (int) $price;
    }

    public function applyDiscount(string $code): array
    {
        $code = trim($code);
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
        $shipping = 0;

        return [
            'cart' => $cart,
            'items' => $cart->items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'discount_total' => $discountTotal,
            'shipping_total' => $shipping,
            'total' => max(0, $subtotal - $discountTotal + $shipping),
            'requires_shipping' => $requiresShipping,
            'count' => $cart->count,
        ];
    }
}
