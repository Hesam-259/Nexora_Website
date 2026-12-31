<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\License;
use Illuminate\Support\Facades\Auth;

class LicenseController extends Controller
{
    public function index()
    {
        $licenses = Auth::user()->licenses()->with(['product', 'plan', 'activations'])->latest()->paginate(10);

        return view('customer.licenses', compact('licenses') + ['title' => 'لایسنس‌ها']);
    }

    public function deactivate(License $license, int $activationId)
    {
        $this->authorize('view', $license);
        abort_if($license->user_id !== Auth::id(), 403);
        $activation = $license->activations()->whereKey($activationId)->firstOrFail();
        $activation->update(['deactivated_at' => now()]);

        return back()->with('success', 'دستگاه غیرفعال شد و سهمیه فعال‌سازی آزاد گردید.');
    }

    public function subscriptions()
    {
        $subscriptions = Auth::user()->subscriptions()->with(['product', 'plan', 'license'])->latest()->paginate(10);

        return view('customer.subscriptions', compact('subscriptions') + ['title' => 'اشتراک‌ها']);
    }
}
