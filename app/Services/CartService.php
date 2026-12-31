<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductPlan;
use App\Models\ProductVariant;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

    /** Merge the guest cart into the user cart after login. Matches product, plan and variant exactly. */
    public function mergeOnLogin(int $userId): void
    {
        $sid = session('cart_session');
        if (! $sid) {
            return;
        }
        $notices = [];

        DB::transaction(function () use ($sid, $userId, &$notices) {
            $guest = Cart::where('session_id', $sid)->lockForUpdate()->first();
            if (! $guest) {
                return;
            }
            $cart = $this->firstOrCreateCart(['user_id' => $userId]);
            Cart::whereKey($cart->id)->lockForUpdate()->first();

            foreach ($guest->items()->orderBy('id')->get() as $item) {
                $product = Product::find($item->product_id);
                $error = null;
                $price = null;
                if (! $product || $product->status !== 'published' || ! $product->is_active || ! $product->is_purchasable) {
                    $notices[] = 'یک محصول سبد خرید مهمان در حال حاضر قابل خرید نیست و به سبد شما اضافه نشد.';

                    continue;
                }
                $price = $this->resolvePrice($product, $item->plan_id ? (int) $item->plan_id : null, $item->variant_id ? (int) $item->variant_id : null, $error);
                if ($price === null) {
                    $notices[] = 'یکی از اقلام سبد خرید مهمان قابل خرید نیست و اضافه نشد: '.($error ?? 'گزینه انتخاب‌شده نامعتبر است.');

                    continue;
                }

                $existing = $cart->items()
                    ->where('product_id', $item->product_id)
                    ->where(function ($q) use ($item) {
                        $item->plan_id === null ? $q->whereNull('plan_id') : $q->where('plan_id', $item->plan_id);
                    })
                    ->where(function ($q) use ($item) {
                        $item->variant_id === null ? $q->whereNull('variant_id') : $q->where('variant_id', $item->variant_id);
                    })
                    ->lockForUpdate()
                    ->first();

                $mergedQuantity = min(100, (int) ($existing?->quantity ?? 0) + (int) $item->quantity);
                if ($product->track_stock) {
                    $variant = $item->variant_id ? ProductVariant::where('product_id', $product->id)->find($item->variant_id) : null;
                    $available = $this->inventory->available($product, $variant);
                    if ($available <= 0) {
                        $notices[] = 'موجودی «'.$product->name.'» تمام شده و این قلم به سبد شما اضافه نشد.';

                        continue;
                    }
                    if ($mergedQuantity > $available) {
                        $mergedQuantity = $available;
                        $notices[] = 'تعداد «'.$product->name.'» بر اساس موجودی به '.$available.' کاهش یافت.';
                    }
                }
                if ($mergedQuantity < 1) {
                    continue;
                }
                if ($existing) {
                    if ($mergedQuantity !== (int) $existing->quantity) {
                        $notices[] = 'تعداد «'.$product->name.'» در سبد خرید به '.$mergedQuantity.' تنظیم شد.';
                    }
                    $existing->update(['quantity' => $mergedQuantity, 'unit_price' => $price]);
                } else {
                    $cart->items()->create([
                        'product_id' => $item->product_id,
                        'plan_id' => $item->plan_id,
                        'variant_id' => $item->variant_id,
                        'quantity' => $mergedQuantity,
                        'unit_price' => $price,
                    ]);
                }
            }
            $guest->items()->delete();
            $guest->delete();
        });

        session()->forget('cart_session');
        if ($notices !== []) {
            session()->flash('cart_merge_notices', array_values(array_unique($notices)));
        }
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

        return DB::transaction(function () use ($product, $planId, $variantId, $quantity, $price) {
            $cart = $this->current();
            Cart::whereKey($cart->id)->lockForUpdate()->first();
            $existing = $cart->items()->where('product_id', $product->id)
                ->where(fn ($q) => $planId === null ? $q->whereNull('plan_id') : $q->where('plan_id', $planId))
                ->where(fn ($q) => $variantId === null ? $q->whereNull('variant_id') : $q->where('variant_id', $variantId))
                ->lockForUpdate()
                ->first();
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
        });
    }

    public function updateQuantity(int $itemId, int $quantity): array
    {
        return DB::transaction(function () use ($itemId, $quantity) {
            $cart = $this->current();
            Cart::whereKey($cart->id)->lockForUpdate()->first();
            $item = $cart->items()->whereKey($itemId)->lockForUpdate()->firstOrFail();
            if ($quantity <= 0) {
                $item->delete();

                return ['ok' => true, 'message' => 'محصول از سبد خرید حذف شد.'];
            }
            $quantity = min(100, $quantity);
            $item->load('product', 'plan', 'variant');
            $product = $item->product;
            if (! $product || $product->status !== 'published' || ! $product->is_active) {
                return ['ok' => false, 'message' => 'این محصول در حال حاضر قابل خرید نیست.'];
            }
            $price = $this->resolvePrice($product, $item->plan_id, $item->variant_id, $error);
            if ($price === null) {
                return ['ok' => false, 'message' => $error ?? 'گزینه انتخاب‌شده معتبر نیست.'];
            }
            if ($product->track_stock) {
                $variant = $item->variant_id ? ProductVariant::where('product_id', $product->id)->find($item->variant_id) : null;
                $available = $this->inventory->available($product, $variant);
                if ($quantity > $available) {
                    return ['ok' => false, 'message' => 'موجودی کافی نیست. موجودی قابل خرید: '.$available];
                }
            }
            $item->update(['quantity' => $quantity, 'unit_price' => $price]);

            return ['ok' => true, 'message' => 'سبد خرید به‌روزرسانی شد.'];
        });
    }

    public function remove(int $itemId): void
    {
        DB::transaction(function () use ($itemId) {
            $cart = $this->current();
            Cart::whereKey($cart->id)->lockForUpdate()->first();
            $cart->items()->whereKey($itemId)->delete();
        });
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
            if (in_array($plan->price_type, ['custom', 'contact'], true)) {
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
        $summary = $this->summary();
        $discount = Discount::where('code', $code)->first();
        if (! $discount || ! $discount->isValidFor((int) $summary['subtotal'])) {
            return ['ok' => false, 'message' => 'کد تخفیف معتبر نیست یا شرایط استفاده را ندارد.'];
        }
        session(['discount_code' => $discount->code]);

        return ['ok' => true, 'message' => 'کد تخفیف اعمال شد.', 'discount' => $discount->calculate((int) $summary['subtotal'])];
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

    /**
     * Canonical cart summary. Totals always use current database prices, never stored or
     * client-side values. Stale item prices are updated and reported in price_changes.
     */
    public function summary(): array
    {
        $cart = $this->current();
        $subtotal = 0;
        $count = 0;
        $requiresShipping = false;
        $priceChanges = [];
        $issues = [];

        foreach ($cart->items as $item) {
            $count += max(0, (int) $item->quantity);
            $product = $item->product;
            $reason = null;
            $price = null;
            if (! $product || $product->status !== 'published' || ! $product->is_active) {
                $reason = 'این محصول در حال حاضر قابل خرید نیست.';
            } else {
                $price = $this->resolvePrice($product, $item->plan_id, $item->variant_id, $reason);
            }
            if ($price === null) {
                $item->setAttribute('unavailable', true);
                $item->setAttribute('unavailable_reason', $reason ?? 'این محصول قابل خرید نیست.');
                $issues[] = ['item_id' => $item->id, 'product_id' => $item->product_id, 'reason' => $item->unavailable_reason];

                continue;
            }
            $item->setAttribute('unavailable', false);
            if ((int) $item->unit_price !== $price) {
                $priceChanges[] = [
                    'item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'old_price' => (int) $item->unit_price,
                    'new_price' => $price,
                ];
                $item->unit_price = $price;
                CartItem::whereKey($item->id)->update(['unit_price' => $price]);
            }
            if ($product->track_stock) {
                $variant = $item->variant_id ? ProductVariant::where('product_id', $product->id)->find($item->variant_id) : null;
                $available = $this->inventory->available($product, $variant);
                $item->setAttribute('available_quantity', $available);
                if ((int) $item->quantity > $available) {
                    $reason = 'موجودی کافی نیست. موجودی قابل خرید: '.$available;
                    $item->setAttribute('unavailable', true);
                    $item->setAttribute('unavailable_reason', $reason);
                    $issues[] = ['item_id' => $item->id, 'product_id' => $item->product_id, 'reason' => $reason];

                    continue;
                }
            }
            $subtotal += $price * max(1, (int) $item->quantity);
            if ($product->requires_shipping) {
                $requiresShipping = true;
            }
        }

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
            'count' => $count,
            'price_changes' => $priceChanges,
            'issues' => $issues,
        ];
    }
}
