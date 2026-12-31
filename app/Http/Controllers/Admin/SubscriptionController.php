<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Services\AuditLogger;
use App\Services\LicenseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('subscriptions.manage'), 403);
        $query = Subscription::with(['user', 'product', 'plan']);
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        if ($q = trim((string) $request->get('q'))) {
            $query->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
        }
        $subscriptions = $query->latest()->paginate(15)->withQueryString();

        return view('admin.subscriptions.index', compact('subscriptions') + ['title' => 'اشتراک‌ها']);
    }

    public function update(Request $request, Subscription $subscription, LicenseService $licenses)
    {
        abort_unless(auth()->user()->hasPermission('subscriptions.manage'), 403);
        $data = $request->validate([
            'status' => ['required', 'in:active,pending,expired,cancelled'],
            'renew_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'renewal_key' => ['nullable', 'string', 'max:100'],
            'auto_renew' => ['nullable', 'boolean'],
        ]);

        try {
            DB::transaction(function () use ($subscription, $data, $request, $licenses) {
                $subscription = Subscription::whereKey($subscription->id)->lockForUpdate()->firstOrFail();
                $update = ['status' => $data['status'], 'auto_renew' => $request->boolean('auto_renew')];

                if (! empty($data['renew_days'])) {
                    $key = trim((string) ($data['renewal_key'] ?? ''));
                    // Idempotent renewal: the same form submission (same key) never extends twice.
                    if ($key !== '' && $subscription->last_renewal_key && hash_equals((string) $subscription->last_renewal_key, $key)) {
                        return;
                    }
                    if ($subscription->status === 'cancelled') {
                        throw new \RuntimeException('اشتراک لغوشده را نمی‌توان بدون بررسی مجدد تمدید کرد.');
                    }
                    $base = $subscription->ends_at && $subscription->ends_at->isFuture() ? $subscription->ends_at->copy() : now();
                    $expires = $base->addDays((int) $data['renew_days']);
                    $update['ends_at'] = $expires;
                    $update['status'] = 'active';
                    if ($key !== '') {
                        $update['last_renewal_key'] = $key;
                    }
                    $subscription->update($update);
                    if ($subscription->license) {
                        $licenses->syncLicenseStatus($subscription->license, 'active', $expires);
                    }

                    return;
                }

                if ($data['status'] === 'active' && $subscription->ends_at && $subscription->ends_at->isPast()) {
                    throw new \RuntimeException('اشتراک منقضی‌شده بدون وارد کردن روز تمدید قابل فعال‌سازی نیست.');
                }

                $subscription->update($update);
                if ($subscription->license) {
                    $licenses->syncLicenseStatus(
                        $subscription->license,
                        $data['status'],
                        $data['status'] === 'active' ? $subscription->ends_at : null
                    );
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        AuditLogger::log('subscription.update', 'ویرایش اشتراک #'.$subscription->id, $subscription);

        return back()->with('success', 'اشتراک به‌روزرسانی شد.');
    }
}
