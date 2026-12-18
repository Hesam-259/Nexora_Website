<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    protected $fillable = ['code', 'type', 'value', 'min_order_total', 'max_uses', 'used_count', 'starts_at', 'expires_at', 'is_active', 'description'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'expires_at' => 'datetime', 'is_active' => 'boolean'];
    }

    public function isValidFor(int $subtotal): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }
        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return false;
        }
        if ($this->min_order_total !== null && $subtotal < $this->min_order_total) {
            return false;
        }

        return true;
    }

    public function calculate(int $subtotal): int
    {
        if ($this->type === 'percent') {
            return (int) min($subtotal, floor($subtotal * min(100, $this->value) / 100));
        }

        return (int) min($subtotal, $this->value);
    }
}
