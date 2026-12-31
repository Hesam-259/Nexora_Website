@extends('layouts.admin')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">داشبورد مدیریت</h1>
            <p class="text-sm text-muted mt-1">خلاصه وضعیت واقعی سایت از {{ jalali($from) }} تا {{ jalali($to) }}</p>
        </div>
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <div><label class="label text-xs mb-1" for="from">از تاریخ</label><input id="from" type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="input input-sm" dir="ltr"></div>
            <div><label class="label text-xs mb-1" for="to">تا تاریخ</label><input id="to" type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="input input-sm" dir="ltr"></div>
            <button class="btn btn-primary btn-sm">اعمال</button>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-ghost btn-sm">۳۰ روز اخیر</a>
        </form>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 mb-6">
        <div class="card-glass p-5">
            <p class="text-xs text-muted">درآمد خالص در بازه</p>
            <p class="mt-2 text-2xl font-extrabold text-primary2">{{ toman($stats['net_revenue']) }}</p>
            <p class="mt-1 text-xs text-muted">ناخالص: {{ toman($stats['gross_revenue']) }} — بازپرداخت: {{ toman($stats['refunds_total']) }}</p>
            <p class="mt-1 text-xs text-muted">{{ fa_num($stats['paid_orders_count']) }} سفارش پرداخت‌شده — {{ fa_num($stats['partial_refund_orders']) }} جزئی — {{ fa_num($stats['full_refund_orders']) }} کامل</p>
        </div>
        <div class="card p-5">
            <p class="text-xs text-muted">سفارش‌های بازه</p>
            <p class="mt-2 text-2xl font-extrabold">{{ fa_num($stats['orders_count']) }}</p>
            <p class="mt-1 text-xs text-muted">{{ fa_num($stats['pending_orders']) }} سفارش در انتظار تأیید/پرداخت</p>
        </div>
        <div class="card p-5">
            <p class="text-xs text-muted">کاربران</p>
            <p class="mt-2 text-2xl font-extrabold">{{ fa_num($stats['total_users']) }}</p>
            <p class="mt-1 text-xs text-muted">{{ fa_num($stats['new_users']) }} ثبت‌نام جدید در بازه</p>
        </div>
        <div class="card p-5">
            <p class="text-xs text-muted">پشتیبانی</p>
            <p class="mt-2 text-2xl font-extrabold">{{ fa_num($stats['open_tickets']) }}</p>
            <p class="mt-1 text-xs text-muted">{{ fa_num($stats['new_services']) }} درخواست خدمات حضوری جدید</p>
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-3 items-start">
        <div class="card p-5 xl:col-span-2">
            <h2 class="font-bold mb-1">درآمد خالص ۶ ماه اخیر</h2>
            <p class="text-xs text-muted mb-5">پرداخت‌های تأییدشده منهای بازپرداخت‌های تکمیل‌شده هر ماه</p>
            @php $hasRevenue = collect($monthly)->contains(fn ($m) => $m['gross'] > 0 || $m['refunds'] > 0); @endphp
            @if(! $hasRevenue)
                <div class="empty-state py-10"><x-icon name="chart" class="w-10 h-10 opacity-40" /><p class="mt-2 text-sm">هنوز پرداخت تأییدشده‌ای ثبت نشده است. پس از ثبت اولین پرداخت، نمودار درآمد اینجا نمایش داده می‌شود.</p></div>
            @else
                <div class="flex items-end gap-4 h-48 pt-4">
                    @foreach($monthly as $m)
                        <div class="flex-1 flex flex-col items-center gap-2 h-full justify-end">
                            <span class="text-[10px] text-muted whitespace-nowrap">{{ $m['total'] > 0 ? toman($m['total'], false) : '' }}</span>
                            <div class="w-full rounded-t-lg relative" style="height: {{ max(4, round(max(0, $m['total']) / $maxMonth * 100)) }}%; background: linear-gradient(180deg, var(--primary-2), var(--primary)); min-height: 6px;"></div>
                            <span class="text-xs text-muted">{{ $m['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card p-5">
            <h2 class="font-bold mb-4">موجودی و محصولات</h2>
            <div class="space-y-3 text-sm">
                <div class="flex justify-between"><span class="text-muted">محصولات منتشرشده</span><span class="font-bold">{{ fa_num($stats['published_products']) }} از {{ fa_num($stats['products_count']) }}</span></div>
                <div class="flex justify-between"><span class="text-muted">لایسنس‌های فعال</span><span class="font-bold">{{ fa_num($stats['active_licenses']) }}</span></div>
                <div class="flex justify-between"><span class="text-muted">اشتراک‌های فعال</span><span class="font-bold">{{ fa_num($stats['active_subscriptions']) }}</span></div>
                <div class="flex justify-between"><span class="text-muted">پرداخت‌های در انتظار</span><span class="font-bold">{{ fa_num($stats['pending_payments']) }}</span></div>
                <div class="flex justify-between"><span class="text-muted">پرداخت‌های ناموفق</span><span class="font-bold">{{ fa_num($stats['failed_payments']) }}</span></div>
                <div class="flex justify-between"><span class="text-muted">پرداخت اضافی در انتظار بررسی</span><span class="font-bold text-warning">{{ fa_num($stats['duplicate_payments']) }}</span></div>
                <div class="flex justify-between"><span class="text-muted">پرداخت‌های نیازمند بررسی دستی</span><span class="font-bold">{{ fa_num($stats['manual_review_payments']) }}</span></div>
            </div>
            @if($lowStock->isNotEmpty())
                <div class="divider my-4"></div>
                <p class="text-xs font-bold text-warning mb-2">هشدار موجودی کم</p>
                @foreach($lowStock as $p)
                    <div class="flex justify-between text-xs py-1"><span>{{ $p->name }}</span><span class="text-warning">{{ fa_num($p->stock_quantity) }} عدد</span></div>
                @endforeach
            @endif
        </div>

        <div class="card p-5 xl:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold">سفارش‌های اخیر</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-xs text-primary2 hover:underline">همه سفارش‌ها</a>
            </div>
            @if($recentOrders->isEmpty())
                <div class="empty-state py-8"><p class="text-sm">هنوز سفارشی ثبت نشده است.</p></div>
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>شماره</th><th>مشتری</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
                        <tbody>
                            @foreach($recentOrders as $order)
                                <tr>
                                    <td><a href="{{ route('admin.orders.show', $order) }}" class="font-bold text-primary2" dir="ltr">{{ $order->order_number }}</a></td>
                                    <td>{{ $order->user?->name }}</td>
                                    <td>{{ toman($order->total) }}</td>
                                    <td><span class="badge {{ $order->payment_status === 'paid' ? 'badge-success' : 'badge-warning' }}">{{ $order->status_label }}</span></td>
                                    <td class="text-xs text-muted">{{ jalali($order->created_at) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card p-5">
            <h2 class="font-bold mb-4">فعالیت‌های اخیر</h2>
            @forelse($recentAudit as $log)
                <div class="py-2.5 border-b border-line last:border-0 text-xs">
                    <p class="font-medium text-sm">{{ $log->description ?: $log->action }}</p>
                    <p class="text-muted mt-0.5">{{ $log->user?->name ?? 'سیستم' }} — {{ jalali_datetime($log->created_at) }}</p>
                </div>
            @empty
                <p class="text-sm text-muted">فعالیتی ثبت نشده است.</p>
            @endforelse
        </div>
    </div>
@endsection
