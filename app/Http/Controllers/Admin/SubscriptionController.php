<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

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

    public function update(Request $request, Subscription $subscription)
    {
        abort_unless(auth()->user()->hasPermission('subscriptions.manage'), 403);
        $data = $request->validate([
            'status' => ['required', 'in:active,pending,expired,cancelled'],
            'renew_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'auto_renew' => ['nullable', 'boolean'],
        ]);
        $update = ['status' => $data['status'], 'auto_renew' => $request->boolean('auto_renew')];
        if (! empty($data['renew_days'])) {
            $base = $subscription->ends_at && $subscription->ends_at->isFuture() ? $subscription->ends_at : now();
            $update['ends_at'] = $base->copy()->addDays((int) $data['renew_days']);
            $update['status'] = 'active';
            if ($subscription->license) {
                $subscription->license->update(['expires_at' => $update['ends_at'], 'status' => 'active']);
            }
        } elseif ($data['status'] === 'cancelled' && $subscription->license) {
            $subscription->license->update(['status' => 'revoked']);
        }
        $subscription->update($update);
        AuditLogger::log('subscription.update', 'ویرایش اشتراک #'.$subscription->id, $subscription);

        return back()->with('success', 'اشتراک به‌روزرسانی شد.');
    }
}
