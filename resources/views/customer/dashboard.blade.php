@extends('layouts.customer')

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 mb-6">
        @foreach([
            ['label' => 'سفارش‌ها', 'value' => $ordersCount, 'sub' => fa_num($pendingOrders).' در جریان', 'icon' => 'box', 'url' => route('dashboard.orders.index')],
            ['label' => 'لایسنس‌های فعال', 'value' => $licensesCount, 'sub' => fa_num($subscriptionsCount).' اشتراک فعال', 'icon' => 'shield', 'url' => route('dashboard.licenses')],
            ['label' => 'تیکت‌های باز', 'value' => $ticketsCount, 'sub' => 'پشتیبانی', 'icon' => 'ticket', 'url' => route('dashboard.tickets.index')],
            ['label' => 'اعلان‌های خوانده‌نشده', 'value' => $recentNotifications->where('is_read', false)->count(), 'sub' => 'اعلان‌ها', 'icon' => 'bell', 'url' => route('dashboard.notifications')],
        ] as $card)
            <a href="{{ $card['url'] }}" class="card card-hover p-5 block">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-muted">{{ $card['label'] }}</span>
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl text-primary2" style="background: color-mix(in srgb, var(--primary) 14%, transparent);"><x-icon :name="$card['icon']" class="w-4.5 h-4.5" /></span>
                </div>
                <p class="mt-3 text-3xl font-extrabold">{{ fa_num($card['value']) }}</p>
                <p class="mt-1 text-xs text-muted">{{ $card['sub'] }}</p>
            </a>
        @endforeach
    </div>

    <div class="grid gap-5 lg:grid-cols-2 items-start">
        <div class="card p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold">سفارش‌های اخیر</h2>
                <a href="{{ route('dashboard.orders.index') }}" class="text-xs text-primary2 hover:underline">همه سفارش‌ها</a>
            </div>
            @if($recentOrders->isEmpty())
                <div class="empty-state py-8"><p class="text-sm">هنوز سفارشی ثبت نکرده‌اید.</p><a href="{{ route('products.index') }}" class="btn btn-primary btn-sm mt-3">مشاهده محصولات</a></div>
            @else
                <div class="space-y-2">
                    @foreach($recentOrders as $order)
                        <a href="{{ route('dashboard.orders.show', $order) }}" class="flex items-center justify-between gap-2 rounded-xl px-3 py-3 hover:bg-surface2 transition-colors">
                            <div>
                                <p class="text-sm font-bold" dir="ltr">{{ $order->order_number }}</p>
                                <p class="text-xs text-muted">{{ jalali($order->created_at) }} — {{ toman($order->total) }}</p>
                            </div>
                            <span class="badge {{ $order->payment_status === 'paid' ? 'badge-success' : 'badge-warning' }}">{{ $order->status_label }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold">اعلان‌های اخیر</h2>
                <a href="{{ route('dashboard.notifications') }}" class="text-xs text-primary2 hover:underline">همه اعلان‌ها</a>
            </div>
            @if($recentNotifications->isEmpty())
                <div class="empty-state py-8"><p class="text-sm">اعلان جدیدی ندارید.</p></div>
            @else
                <div class="space-y-2">
                    @foreach($recentNotifications as $n)
                        <form method="POST" action="{{ route('dashboard.notifications.read', $n->id) }}">
                            @csrf
                            <button class="w-full text-start flex items-start gap-2.5 rounded-xl px-3 py-3 hover:bg-surface2 transition-colors">
                                <span class="mt-1.5 h-2 w-2 rounded-full shrink-0" style="background: {{ $n->is_read ? 'var(--border)' : 'var(--primary)' }};"></span>
                                <span class="min-w-0">
                                    <span class="block text-sm {{ $n->is_read ? '' : 'font-bold' }}">{{ $n->title }}</span>
                                    <span class="block text-xs text-muted mt-0.5">{{ jalali_datetime($n->created_at) }}</span>
                                </span>
                            </button>
                        </form>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card p-5 lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold">لایسنس‌های فعال</h2>
                <a href="{{ route('dashboard.licenses') }}" class="text-xs text-primary2 hover:underline">مدیریت لایسنس‌ها</a>
            </div>
            @if($activeLicenses->isEmpty())
                <div class="empty-state py-8"><p class="text-sm">هنوز لایسنس فعالی ندارید. با خرید محصولات نرم‌افزاری، لایسنس شما به‌صورت خودکار صادر می‌شود.</p></div>
            @else
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach($activeLicenses as $license)
                        <div class="rounded-xl border border-line p-4" style="background: var(--surface-2);">
                            <div class="flex items-center justify-between gap-2">
                                <p class="font-bold text-sm">{{ $license->product?->name }}</p>
                                <span class="badge {{ $license->isValid() ? 'badge-success' : 'badge-danger' }}">{{ $license->status_label }}</span>
                            </div>
                            <div class="mt-2 flex items-center gap-2">
                                <code class="text-xs font-bold tracking-wider" dir="ltr">{{ $license->license_key }}</code>
                                <button type="button" class="btn btn-ghost btn-xs" data-copy="{{ $license->license_key }}"><x-icon name="copy" class="w-3.5 h-3.5" /></button>
                            </div>
                            <p class="mt-2 text-xs text-muted">{{ $license->expires_at ? 'انقضا: '.jalali($license->expires_at) : 'مادام‌العمر' }} — دستگاه‌های فعال: {{ fa_num($license->activeActivations->count()) }} از {{ fa_num($license->max_activations) }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
