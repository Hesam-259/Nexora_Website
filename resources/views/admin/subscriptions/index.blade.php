@extends('layouts.admin')

@section('content')
    @php $canManage = auth()->user()->hasPermission('subscriptions.manage'); @endphp
    <div class="mb-6"><h1 class="text-2xl font-bold">اشتراک‌ها</h1><p class="text-sm text-muted mt-1">{{ fa_num($subscriptions->total()) }} اشتراک</p></div>
    <form method="GET" class="card p-4 mb-5 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-48"><label class="label text-xs mb-1" for="q">جستجوی کاربر</label><input id="q" name="q" value="{{ request('q') }}" placeholder="نام یا ایمیل" class="input input-sm"></div>
        <div><label class="label text-xs mb-1" for="status">وضعیت</label><select id="status" name="status" class="input input-sm"><option value="">همه</option>@foreach(['active' => 'فعال', 'pending' => 'در انتظار پرداخت', 'expired' => 'منقضی', 'cancelled' => 'لغوشده'] as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
        <button class="btn btn-secondary btn-sm">فیلتر</button>
    </form>
    <div class="space-y-4">
        @forelse($subscriptions as $sub)
            <div class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-bold">{{ $sub->product?->name }} — {{ $sub->plan?->name ?? 'طرح پایه' }} <span class="text-xs text-muted">({{ config('nexora.billing_intervals.'.$sub->billing_interval.'.title') }})</span></p>
                        <p class="text-sm text-muted mt-1">{{ $sub->user?->name }} — <bdi dir="ltr">{{ $sub->user?->email }}</bdi> — {{ toman($sub->price) }}</p>
                        <p class="text-xs text-muted mt-1">شروع: {{ jalali($sub->starts_at) }} — پایان: {{ jalali($sub->ends_at) }} @if($sub->license) — لایسنس: <bdi dir="ltr">{{ $sub->license->license_key }}</bdi>@endif</p>
                    </div>
                    <span class="badge {{ $sub->status === 'active' ? 'badge-success' : ($sub->status === 'pending' ? 'badge-warning' : 'badge-muted') }}">{{ $sub->status_label }}</span>
                </div>
                @if($canManage)
                    <form method="POST" action="{{ route('admin.subscriptions.update', $sub) }}" class="grid gap-3 sm:grid-cols-5 items-end mt-4 pt-4 border-t border-line">
                        @csrf @method('PUT')
                        <input type="hidden" name="renewal_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                        <div><label class="label text-xs mb-1">وضعیت</label><select name="status" class="input input-sm">@foreach(['active' => 'فعال', 'pending' => 'در انتظار پرداخت', 'expired' => 'منقضی', 'cancelled' => 'لغوشده'] as $k => $v)<option value="{{ $k }}" @selected($sub->status === $k)>{{ $v }}</option>@endforeach</select></div>
                        <div><label class="label text-xs mb-1">تمدید (روز)</label><input name="renew_days" type="number" min="1" class="input input-sm" dir="ltr" placeholder="مثلاً 30"></div>
                        <label class="flex items-center gap-2 text-sm pb-2"><input type="checkbox" name="auto_renew" value="1" class="checkbox" @checked($sub->auto_renew)> تمدید خودکار</label>
                        <div class="sm:col-span-2"><button class="btn btn-secondary btn-sm">ذخیره</button></div>
                    </form>
                @endif
            </div>
        @empty
            <div class="card empty-state"><p>اشتراکی ثبت نشده است. با خرید طرح‌های اشتراکی، اشتراک‌ها اینجا نمایش داده می‌شوند.</p></div>
        @endforelse
    </div>
    <div class="mt-4">{{ $subscriptions->links() }}</div>
@endsection
