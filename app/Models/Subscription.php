<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    protected $fillable = [
        'user_id', 'product_id', 'plan_id', 'license_id', 'order_id', 'status', 'starts_at',
        'ends_at', 'auto_renew', 'last_renewal_key', 'price', 'billing_interval',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'auto_renew' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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

    public function getStatusLabelAttribute(): string
    {
        if ($this->status === 'active' && $this->ends_at && $this->ends_at->isPast()) {
            return 'منقضی‌شده';
        }

        return match ($this->status) {
            'active' => 'فعال',
            'pending' => 'در انتظار فعال‌سازی',
            'expired' => 'منقضی‌شده',
            'cancelled' => 'لغوشده',
            default => $this->status,
        };
    }
}
