<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductPlan extends Model
{
    protected $fillable = ['product_id', 'name', 'price_type', 'price', 'billing_interval', 'duration_days', 'features', 'is_popular', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['features' => 'array', 'is_popular' => 'boolean', 'is_active' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'plan_id');
    }

    public function getPriceLabelAttribute(): string
    {
        if ($this->price_type === 'free') {
            return 'رایگان';
        }

        if (in_array($this->price_type, ['custom', 'contact']) || $this->price === null) {
            return 'استعلام قیمت';
        }

        $label = toman($this->price);

        if ($this->price_type === 'subscription' && $this->billing_interval) {
            $label .= ' / '.config('nexora.billing_intervals.'.$this->billing_interval.'.title', '');
        }

        return $label;
    }
}
