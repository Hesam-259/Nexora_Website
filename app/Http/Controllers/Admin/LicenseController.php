<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Product;
use App\Services\AuditLogger;
use App\Services\LicenseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LicenseController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('licenses.manage'), 403);
        $query = License::with(['product', 'user'])->withCount('activeActivations');
        if ($q = trim((string) $request->get('q'))) {
            $hash = License::hashKey($q);
            $query->where(fn ($s) => $s->where('license_key_hash', $hash)
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
                ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$q}%")));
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

        return view('admin.licenses.show', compact('license') + ['title' => 'لایسنس '.$this->mask($license->license_key)]);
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
        $key = $service->generateKey();
        $license = License::create($data + ['license_key' => $key, 'status' => 'active']);
        AuditLogger::log('license.create', 'صدور دستی لایسنس '.$this->mask($key), $license);

        return back()->with('success', 'لایسنس صادر شد: '.$key);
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

        DB::transaction(function () use ($license, $data, $service) {
            $license = License::whereKey($license->id)->lockForUpdate()->firstOrFail();
            if (! empty($data['renew_days'])) {
                $license->update(['max_activations' => $data['max_activations'], 'notes' => $data['notes'] ?? null, 'expires_at' => $data['expires_at'] ?? $license->expires_at]);
                $service->renew($license, (int) $data['renew_days']);
            } else {
                $license->update([
                    'status' => $data['status'],
                    'expires_at' => $data['expires_at'] ?? null,
                    'max_activations' => $data['max_activations'],
                    'notes' => $data['notes'] ?? null,
                ]);
                if (in_array($data['status'], ['revoked', 'expired', 'suspended'], true)) {
                    $license->subscriptions()->update(['status' => $data['status'] === 'revoked' ? 'cancelled' : 'expired']);
                } elseif ($data['status'] === 'active') {
                    $license->subscriptions()->where('status', '!=', 'cancelled')->update(['status' => 'active']);
                }
            }
        });
        AuditLogger::log('license.update', 'ویرایش لایسنس '.$this->mask($license->license_key), $license);

        return back()->with('success', 'لایسنس به‌روزرسانی شد.');
    }

    public function deactivateDevice(License $license, int $activationId)
    {
        abort_unless(auth()->user()->hasPermission('licenses.manage'), 403);
        $activation = $license->activations()->findOrFail($activationId);
        $activation->update(['deactivated_at' => now()]);
        AuditLogger::log('license.device', 'غیرفعال‌سازی دستگاه روی لایسنس '.$this->mask($license->license_key), $license);

        return back()->with('success', 'دستگاه غیرفعال شد.');
    }

    private function mask(?string $key): string
    {
        if (! $key) {
            return '—';
        }

        return substr($key, 0, 8).'****'.substr($key, -4);
    }
}
