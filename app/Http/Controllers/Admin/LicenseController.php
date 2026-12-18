<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Product;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\LicenseService;
use Illuminate\Http\Request;

class LicenseController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('licenses.manage'), 403);
        $query = License::with(['product', 'user'])->withCount('activeActivations');
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($s) => $s->where('license_key', 'like', "%{$q}%")->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$q}%")));
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        $licenses = $query->latest()->paginate(15)->withQueryString();
        $products = Product::orderBy('name')->pluck('name', 'id');

        return view('admin.licenses.index', compact('licenses', 'products') + ['title' => 'لایسنس‌ها']);
    }

    public function show(License $license)
    {
        abort_unless(auth()->user()->hasPermission('licenses.manage'), 403);
        $license->load(['product', 'user', 'plan', 'activations']);

        return view('admin.licenses.show', compact('license') + ['title' => 'لایسنس '.$license->license_key]);
    }

    public function store(Request $request, LicenseService $service)
    {
        abort_unless(auth()->user()->hasPermission('licenses.manage'), 403);
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'user_id' => ['required', 'exists:users,id'],
            'type' => ['required', 'in:lifetime,subscription'],
            'expires_at' => ['nullable', 'date', 'required_if:type,subscription'],
            'max_activations' => ['required', 'integer', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], ['product_id' => 'محصول', 'user_id' => 'کاربر', 'type' => 'نوع لایسنس', 'max_activations' => 'حداکثر فعال‌سازی']);
        $license = License::create($data + ['license_key' => $service->generateKey(), 'status' => 'active']);
        AuditLogger::log('license.create', 'صدور دستی لایسنس '.$license->license_key, $license);

        return back()->with('success', 'لایسنس صادر شد: '.$license->license_key);
    }

    public function update(Request $request, License $license, LicenseService $service)
    {
        abort_unless(auth()->user()->hasPermission('licenses.manage'), 403);
        $data = $request->validate([
            'status' => ['required', 'in:active,revoked,suspended,expired'],
            'expires_at' => ['nullable', 'date'],
            'max_activations' => ['required', 'integer', 'min:1', 'max:100'],
            'renew_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], ['status' => 'وضعیت']);
        $license->update(['status' => $data['status'], 'expires_at' => $data['expires_at'] ?? null, 'max_activations' => $data['max_activations'], 'notes' => $data['notes'] ?? null]);
        if (! empty($data['renew_days'])) {
            $service->renew($license, (int) $data['renew_days']);
            $license->subscriptions ?? null;
        }
        AuditLogger::log('license.update', 'ویرایش لایسنس '.$license->license_key, $license);

        return back()->with('success', 'لایسنس به‌روزرسانی شد.');
    }

    public function deactivateDevice(License $license, int $activationId)
    {
        abort_unless(auth()->user()->hasPermission('licenses.manage'), 403);
        $activation = $license->activations()->findOrFail($activationId);
        $activation->update(['deactivated_at' => now()]);
        AuditLogger::log('license.device', 'غیرفعال‌سازی دستگاه روی لایسنس '.$license->license_key, $license);

        return back()->with('success', 'دستگاه غیرفعال شد.');
    }
}
