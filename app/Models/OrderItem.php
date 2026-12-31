<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'plan_id', 'variant_id', 'name', 'sku', 'type', 'unit_price',
        'quantity', 'total', 'license_id', 'download_access', 'snapshot',
    ];

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'download_access' => 'boolean'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(ProductPlan::class, 'plan_id');
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function refundItems(): HasMany
    {
        return $this->hasMany(RefundItem::class);
    }

    /** Quantity already covered by completed refunds. */
    public function refundedQuantity(): int
    {
        return (int) $this->refundItems()
            ->whereHas('refund', fn ($q) => $q->where('status', 'completed'))
            ->sum('quantity');
    }

    /** Amount already allocated to completed refunds for this item. */
    public function refundedAmount(): int
    {
        return (int) $this->refundItems()
            ->whereHas('refund', fn ($q) => $q->where('status', 'completed'))
            ->sum('amount');
    }

    /** Remaining units that can still be refunded. */
    public function remainingRefundableQuantity(): int
    {
        return max(0, (int) $this->quantity - $this->refundedQuantity());
    }

    /** Remaining item value that can still be allocated to a refund. */
    public function remainingRefundableAmount(): int
    {
        return max(0, (int) $this->total - $this->refundedAmount());
    }
}
