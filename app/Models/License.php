<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class License extends Model
{
    protected $fillable = [
        'product_id', 'user_id', 'order_item_id', 'plan_id', 'license_key', 'license_key_hash', 'status', 'type',
        'expires_at', 'max_activations', 'notes',
    ];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    /**
     * License keys are encrypted at rest (prefixed with "enc:"). Legacy plaintext values
     * remain readable and are encrypted the next time the model is saved.
     */
    public function setLicenseKeyAttribute(?string $value): void
    {
        if ($value === null || trim($value) === '') {
            $this->attributes['license_key'] = null;
            $this->attributes['license_key_hash'] = null;

            return;
        }
        $plain = str_starts_with($value, 'enc:') ? Crypt::decryptString(substr($value, 4)) : $value;
        $plain = strtoupper(trim($plain));
        $this->attributes['license_key'] = 'enc:'.Crypt::encryptString($plain);
        $this->attributes['license_key_hash'] = self::hashKey($plain);
    }

    public function getLicenseKeyAttribute(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        try {
            return str_starts_with($value, 'enc:') ? Crypt::decryptString(substr($value, 4)) : $value;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function hashKey(string $plain): string
    {
        return hash('sha256', strtoupper(trim($plain)));
    }

    public static function findByKey(string $plain): ?self
    {
        $plain = strtoupper(trim($plain));
        if ($plain === '') {
            return null;
        }

        $license = static::where('license_key_hash', self::hashKey($plain))->first();
        if ($license) {
            return $license;
        }

        // Legacy fallback for records created before the hash column existed.
        return static::whereNull('license_key_hash')->where('license_key', $plain)->first();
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

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function activations(): HasMany
    {
        return $this->hasMany(LicenseActivation::class);
    }

    public function activeActivations(): HasMany
    {
        return $this->activations()->whereNull('deactivated_at');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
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
