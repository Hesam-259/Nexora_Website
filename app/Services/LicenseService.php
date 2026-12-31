<?php

namespace App\Services;

use App\Models\License;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
        } while (License::where('license_key_hash', License::hashKey($key))->exists());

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
        $plain = strtoupper(trim($key));
        $license = License::with('product', 'activeActivations')->where('license_key_hash', License::hashKey($plain))->first();
        if (! $license) {
            // Indexed legacy fallback for old plaintext rows not yet migrated with a hash.
            $license = License::with('product', 'activeActivations')
                ->whereNull('license_key_hash')
                ->where('license_key', $plain)
                ->first();
        }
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

        // The plaintext license key is never echoed back: the client already sent it and
        // returning secrets enlarges the exposure surface in logs and responses.
        return [
            'valid' => true,
            'license' => [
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
        $license = License::findByKey($key);
        if (! $license) {
            return ['valid' => false, 'activated' => false, 'reason' => 'not_found', 'message' => 'لایسنس یافت نشد.'];
        }

        // Lock the license row so concurrent activations cannot exceed the device limit.
        return DB::transaction(function () use ($license, $deviceId, $deviceName, $os, $ip) {
            $license = License::whereKey($license->id)->lockForUpdate()->firstOrFail();
            $check = $this->validate((string) $license->license_key);
            if (! $check['valid']) {
                return $check + ['activated' => false];
            }
            $existing = $license->activations()->where('device_id', $deviceId)->first();
            if ($existing && $existing->deactivated_at === null) {
                $existing->update(['last_seen_at' => now(), 'ip' => $ip]);

                return ['valid' => true, 'activated' => true, 'message' => 'دستگاه قبلاً فعال شده است.'];
            }
            $activeCount = $license->activeActivations()->lockForUpdate()->count();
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
        });
    }

    public function deactivate(string $key, string $deviceId): array
    {
        $license = License::findByKey($key);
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

    /**
     * Renew a license and its non-cancelled linked subscriptions consistently.
     * Extension starts from the current expiration when it is still in the future,
     * otherwise from now. A revoked license is never silently reactivated.
     */
    public function renew(License $license, int $days): void
    {
        DB::transaction(function () use ($license, $days) {
            $license = License::whereKey($license->id)->lockForUpdate()->firstOrFail();
            if ($license->status === 'revoked') {
                throw new \RuntimeException('لایسنس لغوشده قابل تمدید نیست.');
            }
            $base = $license->expires_at && $license->expires_at->isFuture() ? $license->expires_at->copy() : now();
            $expires = $base->addDays($days);
            $license->update(['expires_at' => $expires, 'status' => 'active']);
            $license->subscriptions()->where('status', '!=', 'cancelled')->update(['ends_at' => $expires, 'status' => 'active']);
        });
    }

    /**
     * Synchronize license status and expiration with a subscription state.
     * - pending subscriptions suspend the license (no active entitlement)
     * - cancelled subscriptions revoke the license
     * - active subscriptions become expired when the effective end date is in the past
     */
    public function syncLicenseStatus(License $license, string $subscriptionStatus, $endsAt = null): void
    {
        DB::transaction(function () use ($license, $subscriptionStatus, $endsAt) {
            $license = License::whereKey($license->id)->lockForUpdate()->first();
            if (! $license) {
                return;
            }
            $effectiveEnd = $endsAt ? Carbon::parse($endsAt) : $license->expires_at;
            $status = match ($subscriptionStatus) {
                'active' => ($effectiveEnd && $effectiveEnd->isPast()) ? 'expired' : 'active',
                'cancelled' => 'revoked',
                'expired' => 'expired',
                'pending' => $license->status === 'revoked' ? 'revoked' : 'suspended',
                default => $license->status,
            };
            $update = ['status' => $status];
            if ($endsAt) {
                $update['expires_at'] = $effectiveEnd;
            }
            $license->update($update);
        });
    }

    /** Expire due subscriptions and their licenses. Returns counts. */
    public function expireDue(): array
    {
        $subscriptions = 0;
        $licenses = 0;
        $failed = 0;
        $now = now();

        // Process each record in its own transaction so one bad row cannot block the batch.
        Subscription::where('status', 'active')->whereNotNull('ends_at')->where('ends_at', '<=', $now)
            ->orderBy('id')->chunkById(200, function ($due) use (&$subscriptions, &$licenses, &$failed) {
                foreach ($due as $subscription) {
                    try {
                        $expired = DB::transaction(function () use ($subscription) {
                            $fresh = Subscription::whereKey($subscription->id)->lockForUpdate()->first();
                            if (! $fresh || $fresh->status !== 'active' || ! $fresh->ends_at || $fresh->ends_at->isFuture()) {
                                return false;
                            }
                            $fresh->update(['status' => 'expired']);
                            $license = $fresh->license_id ? License::whereKey($fresh->license_id)->lockForUpdate()->first() : null;
                            if ($license && $license->status === 'active') {
                                $license->update(['status' => 'expired']);

                                return true;
                            }

                            return 'license';
                        });
                        if ($expired !== false) {
                            $subscriptions++;
                            if ($expired === true) {
                                $licenses++;
                            }
                        }
                    } catch (\Throwable $e) {
                        $failed++;
                        Log::warning('Subscription expiration failed for one record.', ['subscription_id' => $subscription->id, 'error' => $e->getMessage()]);
                    }
                }
            });

        License::where('status', 'active')->whereNotNull('expires_at')->where('expires_at', '<=', now())
            ->orderBy('id')->chunkById(200, function ($expiredLicenses) use (&$licenses, &$failed) {
                foreach ($expiredLicenses as $license) {
                    try {
                        $didExpire = DB::transaction(function () use ($license) {
                            $fresh = License::whereKey($license->id)->lockForUpdate()->first();
                            if (! $fresh || $fresh->status !== 'active' || ! $fresh->expires_at || $fresh->expires_at->isFuture()) {
                                return false;
                            }
                            $fresh->update(['status' => 'expired']);
                            $fresh->subscriptions()->where('status', 'active')->update(['status' => 'expired']);

                            return true;
                        });
                        if ($didExpire) {
                            $licenses++;
                        }
                    } catch (\Throwable $e) {
                        $failed++;
                        Log::warning('License expiration failed for one record.', ['license_id' => $license->id, 'error' => $e->getMessage()]);
                    }
                }
            });

        return ['subscriptions' => $subscriptions, 'licenses' => $licenses, 'failed' => $failed];
    }
}
