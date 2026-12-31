<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'order_number', 'user_id', 'status', 'payment_status', 'subtotal', 'discount_total',
        'shipping_total', 'total', 'discount_code', 'customer_note', 'admin_note', 'billing_name',
        'billing_email', 'billing_phone', 'shipping_address', 'requires_shipping', 'placed_at',
        'paid_at', 'completed_at', 'shipping_method', 'idempotency_key', 'idempotency_fingerprint',
        'idempotency_request_fingerprint',
    ];

    protected function casts(): array
    {
        return [
            'shipping_address' => 'array',
            'requires_shipping' => 'boolean',
            'placed_at' => 'datetime',
            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function inventoryReservations(): HasMany
    {
        return $this->hasMany(InventoryReservation::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return config('nexora.order_statuses.'.$this->status, $this->status);
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => 'پرداخت‌شده',
            'pending' => 'در انتظار پرداخت',
            'refunded' => 'بازپرداخت‌شده',
            'partially_refunded' => 'بازپرداخت جزئی',
            default => 'پرداخت‌نشده',
        };
    }

    public function getPaymentStatusRawLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => 'پرداخت‌شده',
            'pending' => 'در انتظار پرداخت',
            'refunded' => 'بازپرداخت‌شده',
            'partially_refunded' => 'بازپرداخت جزئی',
            'paid_pending_settlement' => 'تأیید درگاه، در انتظار تسویه سفارش',
            default => 'پرداخت‌نشده',
        };
    }

    public function getIsPaidAttribute(): bool
    {
        return $this->payment_status === 'paid';
    }

    /** Payment states that still allow fulfilment (remaining items may ship/return). */
    public function isPaidForFulfillment(): bool
    {
        return in_array($this->payment_status, ['paid', 'partially_refunded'], true)
            && ! in_array($this->status, ['cancelled', 'refunded'], true);
    }

    /** A return request can be opened while paid (fully or partially) and not fully refunded. */
    public function canRequestReturn(): bool
    {
        return in_array($this->payment_status, ['paid', 'partially_refunded'], true)
            && ! in_array($this->status, ['cancelled', 'refunded'], true);
    }
}
