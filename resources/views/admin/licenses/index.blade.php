@extends('layouts.admin')

@section('content')
    @php $canManage = auth()->user()->hasPermission('licenses.manage'); @endphp
    <div class="mb-6"><h1 class="text-2xl font-bold">لایسنس‌ها</h1><p class="text-sm text-muted mt-1">{{ fa_num($licenses->total()) }} لایسنس</p></div>
    <form method="GET" class="card p-4 mb-5 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-48"><label class="label text-xs mb-1" for="q">جستجو</label><input id="q" name="q" value="{{ request('q') }}" placeholder="کلید لایسنس، کاربر، محصول" class="input input-sm"></div>
        <div><label class="label text-xs mb-1" for="status">وضعیت</label><select id="status" name="status" class="input input-sm"><option value="">همه</option>@foreach(['active' => 'فعال', 'revoked' => 'لغوشده', 'suspended' => 'معلق', 'expired' => 'منقضی'] as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
        <button class="btn btn-secondary btn-sm">فیلتر</button>
    </form>

    <div class="card overflow-hidden mb-6">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>کلید</th><th>محصول</th><th>کاربر</th><th>نوع</th><th>انقضا</th><th>دستگاه‌ها</th><th>وضعیت</th><th></th></tr></thead>
                <tbody>
                    @forelse($licenses as $license)
                        <tr>
                            <td><a href="{{ route('admin.licenses.show', $license) }}" class="font-bold text-primary2 text-xs" dir="ltr">{{ $license->license_key }}</a></td>
                            <td>{{ $license->product?->name ?? '—' }}</td>
                            <td>{{ $license->user?->name }}<span class="block text-xs text-muted" dir="ltr">{{ $license->user?->email }}</span></td>
                            <td>{{ $license->type === 'lifetime' ? 'مادام‌العمر' : 'اشتراکی' }}</td>
                            <td class="text-xs">{{ $license->expires_at ? jalali($license->expires_at) : '—' }}</td>
                            <td>{{ fa_num($license->active_activations_count) }} / {{ fa_num($license->max_activations) }}</td>
                            <td><span class="badge {{ $license->isValid() ? 'badge-success' : ($license->status === 'suspended' ? 'badge-warning' : 'badge-danger') }}">{{ $license->status_label }}</span></td>
                            <td><a href="{{ route('admin.licenses.show', $license) }}" class="btn btn-secondary btn-xs">مدیریت</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty-state"><p>لایسنسی یافت نشد. با ثبت پرداخت سفارش‌های نرم‌افزاری یا صدور دستی، لایسنس ایجاد می‌شود.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $licenses->links() }}

    @if($canManage)
        <form method="POST" action="{{ route('admin.licenses.store') }}" class="card p-5 md:p-6 space-y-4" onsubmit="return confirm('لایسنس دستی صادر شود؟')">
            @csrf
            <h2 class="font-bold text-lg border-b border-line pb-3">صدور دستی لایسنس</h2>
            <p class="text-xs text-muted">برای مواردی مثل هماهنگی‌های ویژه پشتیبانی. صدور دستی در گزارش فعالیت‌ها ثبت می‌شود.</p>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <div><label class="label text-xs mb-1" for="product_id">محصول *</label><select id="product_id" name="product_id" required class="input input-sm">@foreach($products as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></div>
                <div><label class="label text-xs mb-1" for="user_id">شناسه کاربر *</label><input id="user_id" name="user_id" type="number" required class="input input-sm" dir="ltr"></div>
                <div><label class="label text-xs mb-1" for="type">نوع *</label><select id="type" name="type" class="input input-sm"><option value="lifetime">مادام‌العمر</option><option value="subscription">اشتراکی</option></select></div>
                <div><label class="label text-xs mb-1" for="expires_at">انقضا (برای اشتراکی)</label><input id="expires_at" name="expires_at" type="date" class="input input-sm" dir="ltr"></div>
                <div><label class="label text-xs mb-1" for="max_activations">حداکثر فعال‌سازی *</label><input id="max_activations" name="max_activations" type="number" min="1" max="100" value="1" required class="input input-sm" dir="ltr"></div>
                <div class="sm:col-span-2 lg:col-span-4"><label class="label text-xs mb-1" for="notes">یادداشت</label><input id="notes" name="notes" class="input input-sm"></div>
                <div><button class="btn btn-primary btn-sm w-full">صدور لایسنس</button></div>
            </div>
        </form>
    @endif
@endsection
