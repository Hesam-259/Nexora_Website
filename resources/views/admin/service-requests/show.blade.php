@extends('layouts.admin')

@section('content')
    @php $canManage = auth()->user()->hasPermission('services.manage'); @endphp
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">درخواست خدمات <bdi dir="ltr">{{ $serviceRequest->tracking_code }}</bdi></h1>
            <p class="text-sm text-muted mt-1">{{ $serviceRequest->name }} — ثبت: {{ jalali_datetime($serviceRequest->created_at) }}</p>
        </div>
        <a href="{{ route('admin.service-requests.index') }}" class="btn btn-ghost btn-sm">→ بازگشت به درخواست‌ها</a>
    </div>
    <div class="grid gap-5 xl:grid-cols-[1fr_380px] items-start">
        <div class="space-y-5">
            <div class="card p-5 md:p-6">
                <h2 class="font-bold mb-4">اطلاعات متقاضی</h2>
                <div class="grid gap-4 sm:grid-cols-2 text-sm">
                    <div><p class="text-xs text-muted">نام</p><p class="font-medium mt-1">{{ $serviceRequest->name }}</p></div>
                    <div><p class="text-xs text-muted">تلفن</p><p class="font-medium mt-1" dir="ltr">{{ $serviceRequest->phone }}</p></div>
                    <div><p class="text-xs text-muted">ایمیل</p><p class="font-medium mt-1" dir="ltr">{{ $serviceRequest->email ?: '—' }}</p></div>
                    <div><p class="text-xs text-muted">نوع سازمان</p><p class="font-medium mt-1">{{ config('nexora.organization_types.'.$serviceRequest->organization_type, $serviceRequest->organization_type) }}</p></div>
                    <div><p class="text-xs text-muted">نام سازمان</p><p class="font-medium mt-1">{{ $serviceRequest->organization_name ?: '—' }}</p></div>
                    <div><p class="text-xs text-muted">شهر / نشانی</p><p class="font-medium mt-1">{{ $serviceRequest->city }} @if($serviceRequest->address) — {{ $serviceRequest->address }}@endif</p></div>
                    <div><p class="text-xs text-muted">محصول</p><p class="font-medium mt-1">{{ $serviceRequest->product?->name ?? '—' }}</p></div>
                    <div><p class="text-xs text-muted">تعداد</p><p class="font-medium mt-1">{{ fa_num($serviceRequest->quantity ?? 1) }}</p></div>
                </div>
                <div class="mt-4"><p class="text-xs text-muted">توضیحات درخواست</p><p class="text-sm leading-8 mt-1 whitespace-pre-line">{{ $serviceRequest->description }}</p></div>
                @if($serviceRequest->preferred_date)<p class="text-xs text-muted mt-3">تاریخ ترجیحی مشتری: {{ jalali($serviceRequest->preferred_date) }}</p>@endif
                @if($serviceRequest->quoted_amount !== null)<p class="text-sm mt-3">پیش‌فاکتور: <strong>{{ toman($serviceRequest->quoted_amount) }}</strong></p>@endif
                @if($serviceRequest->scheduled_at)<p class="text-sm mt-1">زمان‌بندی: {{ jalali_datetime($serviceRequest->scheduled_at) }}</p>@endif
                @if($serviceRequest->admin_note)<div class="mt-4 pt-4 border-t border-line"><p class="text-xs text-muted mb-1">یادداشت مدیر</p><p class="text-sm leading-7">{{ $serviceRequest->admin_note }}</p></div>@endif
            </div>

            <div class="card p-5">
                <h2 class="font-bold mb-4">تاریخچه وضعیت</h2>
                @forelse($serviceRequest->events as $event)
                    <div class="flex gap-3 pb-4 border-b border-line last:border-0 last:pb-0 mb-4 last:mb-0">
                        <span class="mt-1.5 h-2.5 w-2.5 rounded-full shrink-0" style="background: var(--primary);"></span>
                        <div class="text-sm">
                            <p class="font-bold">{{ config('nexora.service_request_statuses.'.$event->status, $event->status) }} <span class="text-xs font-normal text-muted">— {{ $event->user?->name ?? 'سیستم' }} — {{ jalali_datetime($event->created_at) }}</span></p>
                            @if($event->note)<p class="text-muted mt-1 leading-7">{{ $event->note }}</p>@endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-muted">رویدادی ثبت نشده است.</p>
                @endforelse
            </div>
        </div>

        @if($canManage)
            <form method="POST" action="{{ route('admin.service-requests.update', $serviceRequest) }}" class="card p-5 space-y-3 xl:sticky xl:top-24">
                @csrf @method('PUT')
                <h2 class="font-bold">به‌روزرسانی درخواست</h2>
                <div><label class="label text-xs mb-1" for="status">وضعیت</label><select id="status" name="status" class="input input-sm">@foreach(config('nexora.service_request_statuses') as $k => $v)<option value="{{ $k }}" @selected($serviceRequest->status === $k)>{{ $v }}</option>@endforeach</select></div>
                <div><label class="label text-xs mb-1" for="quoted_amount">مبلغ پیش‌فاکتور (تومان)</label><input id="quoted_amount" name="quoted_amount" type="number" min="0" value="{{ $serviceRequest->quoted_amount }}" class="input input-sm" dir="ltr"></div>
                <div><label class="label text-xs mb-1" for="scheduled_at">زمان‌بندی مراجعه</label><input id="scheduled_at" name="scheduled_at" type="datetime-local" value="{{ $serviceRequest->scheduled_at?->format('Y-m-d\TH:i') }}" class="input input-sm" dir="ltr"></div>
                <div><label class="label text-xs mb-1" for="admin_note">یادداشت مدیر</label><textarea id="admin_note" name="admin_note" rows="3" class="input input-sm">{{ $serviceRequest->admin_note }}</textarea></div>
                <div><label class="label text-xs mb-1" for="event_note">توضیح رویداد وضعیت جدید</label><input id="event_note" name="event_note" class="input input-sm" placeholder="در صورت خالی بودن، متن خودکار ثبت می‌شود"></div>
                <button class="btn btn-primary btn-sm w-full">ذخیره و ثبت رویداد</button>
                <p class="text-xs text-muted leading-6">با تغییر وضعیت، کاربر در صورت داشتن حساب، اعلان دریافت می‌کند.</p>
            </form>
        @endif
    </div>
@endsection
