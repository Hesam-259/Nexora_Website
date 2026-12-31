<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

/**
 * Single source of truth for physical stock.
 *
 * Stock is owned by the variant when a variant is selected, otherwise by the product.
 * On-hand stock is never changed at checkout; an active reservation reduces available stock.
 * Available = on-hand - sum(active reservations). Committing a reservation consumes on-hand stock.
 */
class InventoryService
{
    public function reservedQuantity(Product $product, ?ProductVariant $variant = null): int
    {
        return (int) InventoryReservation::where('product_id', $product->id)
            ->where('status', 'active')
            ->when($variant, fn ($q) => $q->where('variant_id', $variant->id), fn ($q) => $q->whereNull('variant_id'))
            ->sum('quantity');
    }

    public function available(Product $product, ?ProductVariant $variant = null): int
    {
        $onHand = $variant ? (int) $variant->stock_quantity : (int) ($product->stock_quantity ?? 0);

        return max(0, $onHand - $this->reservedQuantity($product, $variant));
    }

    /**
     * Reserve stock for one order line inside an existing transaction.
     * Returns the reservation or throws RuntimeException when stock is insufficient.
     */
    public function reserve(Order $order, Product $product, ?ProductVariant $variant, int $quantity, ?int $orderItemId = null): ?InventoryReservation
    {
        if (! $product->track_stock) {
            return null;
        }
        if ($quantity < 1) {
            throw new \RuntimeException('تعداد درخواستی نامعتبر است.');
        }

        // Lock the stock owner row to serialize concurrent reservations.
        $lockedProduct = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
        $lockedVariant = null;
        if ($variant) {
            $lockedVariant = ProductVariant::whereKey($variant->id)->lockForUpdate()->first();
            if (! $lockedVariant || $lockedVariant->product_id !== $lockedProduct->id) {
                throw new \RuntimeException('تنوع انتخاب‌شده معتبر نیست.');
            }
        }
        $available = $this->available($lockedProduct, $lockedVariant);
        if ($available < $quantity) {
            $label = $lockedProduct->name.($lockedVariant ? ' — '.$lockedVariant->name : '');
            throw new \RuntimeException('موجودی کافی برای «'.$label.'» نیست. موجودی قابل خرید: '.$available);
        }

        $hours = max(1, (int) config('nexora.inventory.reservation_hours', 48));

        return InventoryReservation::create([
            'order_id' => $order->id,
            'order_item_id' => $orderItemId,
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'quantity' => $quantity,
            'status' => 'active',
            'expires_at' => now()->addHours($hours),
        ]);
    }

    /** Convert active reservations of an order into committed stock consumption. */
    public function commitOrder(Order $order, ?int $userId = null): void
    {
        DB::transaction(function () use ($order, $userId) {
            $reservations = InventoryReservation::where('order_id', $order->id)
                ->where('status', 'active')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            foreach ($reservations as $reservation) {
                $product = Product::withTrashed()->whereKey($reservation->product_id)->lockForUpdate()->first();
                $variant = $reservation->variant_id ? ProductVariant::whereKey($reservation->variant_id)->lockForUpdate()->first() : null;
                $before = $variant ? (int) $variant->stock_quantity : (int) ($product?->stock_quantity ?? 0);
                $new = max(0, $before - (int) $reservation->quantity);
                $updated = InventoryReservation::whereKey($reservation->id)->where('status', 'active')->update(['status' => 'committed']);
                if (! $updated) {
                    continue;
                }
                if ($variant) {
                    $variant->update(['stock_quantity' => $new]);
                } elseif ($product) {
                    $product->update(['stock_quantity' => $new]);
                }
                InventoryMovement::create([
                    'product_id' => $reservation->product_id,
                    'variant_id' => $reservation->variant_id,
                    'type' => 'out',
                    'quantity' => -(int) $reservation->quantity,
                    'stock_before' => $before,
                    'stock_after' => $new,
                    'reason' => 'تکمیل سفارش '.$order->order_number,
                    'reference' => $order->order_number,
                    'user_id' => $userId ?? $order->user_id,
                ]);
            }
        });
    }

    /** Release active reservations of a cancelled/expired order. */
    public function releaseOrder(Order $order, ?int $userId = null): void
    {
        DB::transaction(function () use ($order, $userId) {
            $reservations = InventoryReservation::where('order_id', $order->id)
                ->where('status', 'active')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            foreach ($reservations as $reservation) {
                $updated = InventoryReservation::whereKey($reservation->id)->where('status', 'active')->update(['status' => 'released']);
                if (! $updated) {
                    continue;
                }
                InventoryMovement::create([
                    'product_id' => $reservation->product_id,
                    'variant_id' => $reservation->variant_id,
                    'type' => 'adjustment',
                    'quantity' => 0,
                    'reason' => 'آزادسازی رزرو سفارش '.$order->order_number,
                    'reference' => $order->order_number,
                    'user_id' => $userId ?? $order->user_id,
                ]);
            }
        });
    }

    /** Release active reservations when the owning order row no longer exists. */
    public function releaseOrderByOrderId(int $orderId): void
    {
        DB::transaction(function () use ($orderId) {
            $reservations = InventoryReservation::where('order_id', $orderId)
                ->where('status', 'active')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            foreach ($reservations as $reservation) {
                InventoryReservation::whereKey($reservation->id)->where('status', 'active')->update(['status' => 'released']);
            }
        });
    }

    /** Manually adjust variant or product stock. */
    public function adjust(Product $product, ?ProductVariant $variant, string $type, int $quantity, string $reason, ?int $userId = null): array
    {
        if (! in_array($type, ['in', 'out', 'adjustment'], true)) {
            throw new \InvalidArgumentException('نوع تراکنش نامعتبر است.');
        }
        if ($quantity < 1) {
            throw new \InvalidArgumentException('تعداد باید حداقل ۱ باشد.');
        }

        return DB::transaction(function () use ($product, $variant, $type, $quantity, $reason, $userId) {
            $lockedProduct = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $lockedVariant = $variant ? ProductVariant::whereKey($variant->id)->where('product_id', $lockedProduct->id)->lockForUpdate()->firstOrFail() : null;
            $before = $lockedVariant ? (int) $lockedVariant->stock_quantity : (int) ($lockedProduct->stock_quantity ?? 0);
            $after = match ($type) {
                'in' => $before + $quantity,
                'out' => max(0, $before - $quantity),
                default => $quantity,
            };
            if ($type === 'out' && $quantity > $before) {
                throw new \RuntimeException('موجودی کافی برای کاهش وجود ندارد.');
            }
            if ($type === 'adjustment' && $after < (int) $this->reservedQuantity($lockedProduct, $lockedVariant)) {
                throw new \RuntimeException('موجودی جدید کمتر از مقدار رزروشده است.');
            }
            if ($lockedVariant) {
                $lockedVariant->update(['stock_quantity' => $after]);
            } else {
                $lockedProduct->update(['stock_quantity' => $after, 'track_stock' => true]);
            }
            $delta = $after - $before;
            InventoryMovement::create([
                'product_id' => $lockedProduct->id,
                'variant_id' => $lockedVariant?->id,
                'type' => $type,
                'quantity' => $delta,
                'stock_before' => $before,
                'stock_after' => $after,
                'reason' => $reason,
                'user_id' => $userId,
            ]);

            return ['before' => $before, 'after' => $after, 'delta' => $delta];
        });
    }

    /**
     * Restock a physical returned unit after an authorized inspection confirmation.
     * Idempotent per reference (for example RETURN-{returnId}-ITEM-{itemId}): a repeated
     * confirmation returns null and creates no second movement.
     */
    public function restockOrderItem(OrderItem $item, int $quantity, string $reference, ?int $userId = null, string $reason = 'بازگشت کالا'): ?InventoryMovement
    {
        if ($quantity < 1) {
            throw new \RuntimeException('تعداد بازگشت به موجودی نامعتبر است.');
        }

        return DB::transaction(function () use ($item, $quantity, $reference, $userId, $reason) {
            if (InventoryMovement::where('reference', $reference)->where('type', 'in')->exists()) {
                return null;
            }
            $item = OrderItem::whereKey($item->id)->first();
            $product = $item ? Product::withTrashed()->whereKey($item->product_id)->lockForUpdate()->first() : null;
            if (! $item || ! $product) {
                return null;
            }
            $variant = $item->variant_id ? ProductVariant::whereKey($item->variant_id)->lockForUpdate()->first() : null;
            if (! $variant && ! $product->track_stock) {
                return null;
            }
            $before = $variant ? (int) $variant->stock_quantity : (int) ($product->stock_quantity ?? 0);
            $after = $before + $quantity;
            if ($variant) {
                $variant->update(['stock_quantity' => $after]);
            } else {
                $product->update(['stock_quantity' => $after, 'track_stock' => true]);
            }

            return InventoryMovement::create([
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'type' => 'in',
                'quantity' => $quantity,
                'stock_before' => $before,
                'stock_after' => $after,
                'reason' => $reason,
                'reference' => $reference,
                'user_id' => $userId,
            ]);
        });
    }

    /** Remove stock from on-hand when a physical return is received (if previously committed). */
    public function releaseReservation(InventoryReservation $reservation, string $reason = 'آزادسازی رزرو'): void
    {
        DB::transaction(function () use ($reservation, $reason) {
            $updated = InventoryReservation::whereKey($reservation->id)->where('status', 'active')->update(['status' => 'released']);
            if (! $updated) {
                return;
            }
            InventoryMovement::create([
                'product_id' => $reservation->product_id,
                'variant_id' => $reservation->variant_id,
                'type' => 'adjustment',
                'quantity' => 0,
                'reason' => $reason,
                'reference' => 'RES-'.$reservation->id,
            ]);
        });
    }
}
