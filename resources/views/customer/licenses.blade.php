@extends('layouts.customer')

@section('content')
    <div class="space-y-4">
        @forelse($licenses as $license)
            <div class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-lg">{{ $license->product?->name }}</h2>
                        <p class="text-xs text-muted mt-1">{{ $license->plan?->name }} — نوع: {{ $license->type === 'lifetime' ? 'مادام‌العمر' : 'اشتراکی' }} — {{ $license->expires_at ? 'انقضا: '.jalali($license->expires_at) : 'بدون تاریخ انقضا' }}</p>
                    </div>
                    <span class="badge {{ $license->isValid() ? 'badge-success' : 'badge-danger' }}">{{ $license->status_label }}</span>
                </div>
                <div class="mt-4 rounded-xl border border-line p-4 flex flex-wrap items-center justify-between gap-3" style="background: var(--surface-2);">
                    <div>
                        <p class="text-xs text-muted">کلید لایسنس</p>
                        <code class="font-extrabold tracking-widest text-sm sm:text-base" dir="ltr">{{ $license->license_key }}</code>
                    </div>
                    <button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $license->license_key }}"><x-icon name="copy" class="w-4 h-4" /> کپی کلید</button>
                </div>

                <div class="mt-5">
                    <h3 class="font-bold text-sm mb-2">دستگاه‌های فعال ({{ fa_num($license->activations->whereNull('deactivated_at')->count()) }} از {{ fa_num($license->max_activations) }})</h3>
                    @if($license->activations->whereNull('deactivated_at')->isEmpty())
                        <p class="text-sm text-muted">هنوز دستگاهی فعال نشده است. کلید را در نرم‌افزار وارد کنید.</p>
                    @else
                        <div class="space-y-2">
                            @foreach($license->activations->whereNull('deactivated_at') as $activation)
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-line px-4 py-3 text-sm">
                                    <div>
                                        <p class="font-medium">{{ $activation->device_name ?: 'دستگاه بدون نام' }} <span class="text-xs text-muted" dir="ltr">({{ $activation->os ?: 'نامشخص' }})</span></p>
                                        <p class="text-xs text-muted mt-0.5">شناسه: <bdi dir="ltr">{{ $activation->device_id }}</bdi> — فعال‌سازی: {{ jalali($activation->activated_at) }} — آخرین اتصال: {{ jalali($activation->last_seen_at) }}</p>
                                    </div>
                                    <form method="POST" action="{{ route('dashboard.licenses.deactivate', [$license, $activation->id]) }}" onsubmit="return confirm('آیا از غیرفعال‌سازی این دستگاه مطمئن هستید؟')">
                                        @csrf
                                        <button class="btn btn-ghost btn-xs text-danger">غیرفعال‌سازی دستگاه</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="card empty-state">
                <x-icon name="shield" class="w-12 h-12 opacity-40" />
                <p class="mt-3 font-medium text-text">هنوز لایسنسی ندارید.</p>
                <p class="text-sm mt-1">با خرید محصولات نرم‌افزاری، کلید لایسنس به‌صورت خودکار صادر می‌شود.</p>
                <a href="{{ route('products.index') }}" class="btn btn-primary btn-sm mt-4">مشاهده محصولات</a>
            </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $licenses->links() }}</div>
@endsection
