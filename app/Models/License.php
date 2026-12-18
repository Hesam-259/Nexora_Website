<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class License extends Model
{
    protected $fillable = [
        'product_id', 'user_id', 'order_item_id', 'plan_id', 'license_key', 'status', 'type',
        'expires_at', 'max_activations', 'notes',
    ];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(ProductPlan::class, 'plan_id');
    }

    public function activations(): HasMany
    {
        return $this->hasMany(LicenseActivation::class);
    }

    public function activeActivations(): HasMany
    {
        return $this->activations()->whereNull('deactivated_at');
    }

    public function isValid(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        return $this->expires_at === null || $this->expires_at->isFuture();
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->status === 'active' && $this->expires_at && $this->expires_at->isPast()) {
            return 'منقضی‌شده';
        }

        return match ($this->status) {
            'active' => 'فعال',
            'revoked' => 'لغوشده',
            'suspended' => 'معلق',
            'expired' => 'منقضی‌شده',
            default => $this->status,
        };
    }
}
