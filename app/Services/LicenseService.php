<?php

namespace App\Services;

use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Str;

class LicenseService
{
    public function generateKey(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $groups = [];
            for ($g = 0; $g < 4; $g++) {
                $part = '';
                for ($i = 0; $i < 4; $i++) {
                    $part .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                }
                $groups[] = $part;
            }
            $key = 'NXR-'.implode('-', $groups);
        } while (License::where('license_key', $key)->exists());

        return $key;
    }

    public function createForOrderItem(OrderItem $item, User $user, ?int $maxActivations = null): ?License
    {
        $product = $item->product;
        if (! $product || ! in_array($product->type, ['software', 'digital', 'hybrid', 'bundle'])) {
            return null;
        }

        $plan = $item->plan;
        $priceType = $plan?->price_type ?? $product->price_type;
        $type = $priceType === 'subscription' ? 'subscription' : 'lifetime';
        $expiresAt = null;
        $interval = $plan?->billing_interval ?? $product->billing_interval;
        $days = $plan?->duration_days;
        if ($type === 'subscription') {
            if (! $days && $interval) {
                $days = config('nexora.billing_intervals.'.$interval.'.days', 30);
            }
            $expiresAt = now()->addDays((int) ($days ?: 30));
        }

        return License::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'order_item_id' => $item->id,
            'plan_id' => $item->plan_id,
            'license_key' => $this->generateKey(),
            'status' => 'active',
            'type' => $type,
            'expires_at' => $expiresAt,
            'max_activations' => $maxActivations ?? 2,
        ]);
    }

    /** Validate a license key for a product (machine API). */
    public function validate(string $key, ?string $productSlug = null): array
    {
        $license = License::with('product', 'activeActivations')->where('license_key', $key)->first();
        if (! $license) {
            return ['valid' => false, 'reason' => 'not_found', 'message' => 'لایسنس یافت نشد.'];
        }
        if ($productSlug && $license->product?->slug !== $productSlug) {
            return ['valid' => false, 'reason' => 'product_mismatch', 'message' => 'لایسنس به این محصول تعلق ندارد.'];
        }
        if ($license->status !== 'active') {
            return ['valid' => false, 'reason' => 'status_'.$license->status, 'message' => 'لایسنس فعال نیست.'];
        }
        if ($license->expires_at && $license->expires_at->isPast()) {
            return ['valid' => false, 'reason' => 'expired', 'message' => 'لایسنس منقضی شده است.', 'expires_at' => $license->expires_at->toIso8601String()];
        }

        return [
            'valid' => true,
            'license' => [
                'key' => $license->license_key,
                'product' => $license->product?->slug,
                'type' => $license->type,
                'expires_at' => $license->expires_at?->toIso8601String(),
                'max_activations' => $license->max_activations,
                'activations' => $license->activeActivations->count(),
            ],
        ];
    }

    public function activate(string $key, string $deviceId, ?string $deviceName = null, ?string $os = null, ?string $ip = null): array
    {
        $check = $this->validate($key);
        if (! $check['valid']) {
            return $check + ['activated' => false];
        }
        $license = License::where('license_key', $key)->firstOrFail();
        $existing = $license->activations()->where('device_id', $deviceId)->first();
        if ($existing && $existing->deactivated_at === null) {
            $existing->update(['last_seen_at' => now(), 'ip' => $ip]);

            return ['valid' => true, 'activated' => true, 'message' => 'دستگاه قبلاً فعال شده است.'];
        }
        $activeCount = $license->activeActivations()->count();
        if ($activeCount >= $license->max_activations) {
            return ['valid' => false, 'activated' => false, 'reason' => 'activation_limit', 'message' => 'تعداد دستگاه‌های مجاز تکمیل شده است.'];
        }
        if ($existing) {
            $existing->update(['activated_at' => now(), 'last_seen_at' => now(), 'deactivated_at' => null, 'device_name' => $deviceName, 'os' => $os, 'ip' => $ip]);
        } else {
            $license->activations()->create([
                'device_id' => $deviceId,
                'device_name' => $deviceName,
                'os' => $os,
                'ip' => $ip,
                'activated_at' => now(),
                'last_seen_at' => now(),
            ]);
        }

        return ['valid' => true, 'activated' => true, 'message' => 'دستگاه با موفقیت فعال شد.'];
    }

    public function deactivate(string $key, string $deviceId): array
    {
        $license = License::where('license_key', $key)->first();
        if (! $license) {
            return ['valid' => false, 'deactivated' => false, 'reason' => 'not_found'];
        }
        $activation = $license->activations()->where('device_id', $deviceId)->whereNull('deactivated_at')->first();
        if (! $activation) {
            return ['valid' => false, 'deactivated' => false, 'reason' => 'not_activated'];
        }
        $activation->update(['deactivated_at' => now()]);

        return ['valid' => true, 'deactivated' => true];
    }

    /** Ensure a subscription exists for the order item (called on payment fulfillment). */
    public function ensureSubscription(OrderItem $item, User $user, License $license, $order): ?Subscription
    {
        $plan = $item->plan;
        $product = $item->product;
        $priceType = $plan?->price_type ?? $product?->price_type;
        if ($priceType !== 'subscription') {
            return null;
        }

        return Subscription::create([
            'user_id' => $user->id,
            'product_id' => $item->product_id,
            'plan_id' => $item->plan_id,
            'license_id' => $license->id,
            'order_id' => $order->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => $license->expires_at,
            'price' => $item->unit_price,
            'billing_interval' => $plan?->billing_interval ?? $product?->billing_interval,
        ]);
    }

    /** Renew a license and its subscription by N days. */
    public function renew(License $license, int $days): void
    {
        $base = $license->expires_at && $license->expires_at->isFuture() ? $license->expires_at : now();
        $license->update(['expires_at' => $base->copy()->addDays($days), 'status' => 'active']);
    }
}
