@extends('layouts.admin')

@section('content')
    @php $canManage = auth()->user()->hasPermission('licenses.manage'); @endphp
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">لایسنس <bdi dir="ltr" class="text-base sm:text-xl">{{ $license->license_key }}</bdi></h1>
            <p class="text-sm text-muted mt-1">{{ $license->product?->name }} — {{ $license->user?->name }} (<bdi dir="ltr">{{ $license->user?->email }}</bdi>)</p>
        </div>
        <a href="{{ route('admin.licenses.index') }}" class="btn btn-ghost btn-sm">→ بازگشت به لایسنس‌ها</a>
    </div>

    <div class="grid gap-5 xl:grid-cols-[380px_1fr] items-start">
        <div class="space-y-5">
            <div class="card p-5 text-sm space-y-3">
                <h2 class="font-bold">مشخصات لایسنس</h2>
                <div class="flex justify-between gap-2"><span class="text-muted">وضعیت</span><span class="badge {{ $license->isValid() ? 'badge-success' : 'badge-danger' }}">{{ $license->status_label }}</span></div>
                <div class="flex justify-between gap-2"><span class="text-muted">نوع</span><span>{{ $license->type === 'lifetime' ? 'مادام‌العمر' : 'اشتراکی' }}</span></div>
                <div class="flex justify-between gap-2"><span class="text-muted">طرح</span><span>{{ $license->plan?->name ?? '—' }}</span></div>
                <div class="flex justify-between gap-2"><span class="text-muted">انقضا</span><span>{{ $license->expires_at ? jalali($license->expires_at) : 'بدون انقضا' }}</span></div>
                <div class="flex justify-between gap-2"><span class="text-muted">سفارش مرتبط</span><span>{{ $license->order_id ? '#'.$license->order_id : '—' }}</span></div>
                <div class="flex justify-between gap-2"><span class="text-muted">تاریخ صدور</span><span>{{ jalali($license->created_at) }}</span></div>
                @if($license->notes)<div class="divider"></div><p class="text-xs text-muted leading-6">{{ $license->notes }}</p>@endif
            </div>

            @if($canManage)
                <form method="POST" action="{{ route('admin.licenses.update', $license) }}" class="card p-5 space-y-3">
                    @csrf @method('PUT')
                    <h2 class="font-bold">ویرایش لایسنس</h2>
                    <div><label class="label text-xs mb-1" for="status">وضعیت</label><select id="status" name="status" class="input input-sm">@foreach(['active' => 'فعال', 'suspended' => 'معلق', 'revoked' => 'لغوشده', 'expired' => 'منقضی'] as $k => $v)<option value="{{ $k }}" @selected($license->status === $k)>{{ $v }}</option>@endforeach</select></div>
                    <div><label class="label text-xs mb-1" for="expires_at">تاریخ انقضا (خالی = بدون انقضا)</label><input id="expires_at" name="expires_at" type="date" value="{{ $license->expires_at?->format('Y-m-d') }}" class="input input-sm" dir="ltr"></div>
                    <div><label class="label text-xs mb-1" for="max_activations">حداکثر فعال‌سازی</label><input id="max_activations" name="max_activations" type="number" min="1" max="100" value="{{ $license->max_activations }}" class="input input-sm" dir="ltr"></div>
                    <div><label class="label text-xs mb-1" for="renew_days">تمدید (روز — اختیاری)</label><input id="renew_days" name="renew_days" type="number" min="1" class="input input-sm" dir="ltr" placeholder="مثلاً 365"></div>
                    <div><label class="label text-xs mb-1" for="notes">یادداشت</label><textarea id="notes" name="notes" rows="2" class="input input-sm">{{ $license->notes }}</textarea></div>
                    <button class="btn btn-primary btn-sm w-full">ذخیره تغییرات</button>
                </form>
            @endif
        </div>

        <div class="card p-5">
            <h2 class="font-bold mb-4">دستگاه‌های فعال‌سازی‌شده</h2>
            @forelse($license->activations as $activation)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line p-4 text-sm mb-2 {{ $activation->deactivated_at ? 'opacity-60' : '' }}" style="background: var(--surface-2);">
                    <div>
                        <p class="font-medium">{{ $activation->device_name ?: 'دستگاه بدون نام' }} <span class="text-xs text-muted" dir="ltr">({{ $activation->os ?: 'نامشخص' }})</span> @if($activation->deactivated_at)<span class="badge badge-muted">غیرفعال‌شده</span>@else<span class="badge badge-success">فعال</span>@endif</p>
                        <p class="text-xs text-muted mt-1">شناسه: <bdi dir="ltr">{{ $activation->device_id }}</bdi> — فعال‌سازی: {{ jalali_datetime($activation->activated_at) }} — آخرین اتصال: {{ jalali_datetime($activation->last_seen_at) }} @if($activation->ip) — IP: <bdi dir="ltr">{{ $activation->ip }}</bdi>@endif</p>
                    </div>
                    @if($canManage && ! $activation->deactivated_at)
                        <form method="POST" action="{{ route('admin.licenses.devices.deactivate', [$license, $activation->id]) }}" onsubmit="return confirm('این دستگاه غیرفعال شود؟')">@csrf<button class="btn btn-secondary btn-xs">غیرفعال‌سازی</button></form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-muted">هنوز هیچ دستگاهی این لایسنس را فعال نکرده است.</p>
            @endforelse
        </div>
    </div>
@endsection
