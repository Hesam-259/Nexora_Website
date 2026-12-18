@extends('layouts.admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div><h1 class="text-2xl font-bold">سفارش‌ها</h1><p class="text-sm text-muted mt-1">{{ fa_num($orders->total()) }} سفارش</p></div>
    </div>
    <form method="GET" class="card p-4 mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-6 items-end">
        <div class="lg:col-span-2"><label class="label text-xs mb-1" for="q">جستجو</label><input id="q" name="q" value="{{ request('q') }}" placeholder="شماره سفارش، نام، ایمیل، تلفن" class="input input-sm"></div>
        <div><label class="label text-xs mb-1" for="status">وضعیت</label><select id="status" name="status" class="input input-sm"><option value="">همه</option>@foreach(config('nexora.order_statuses') as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="label text-xs mb-1" for="payment_status">پرداخت</label><select id="payment_status" name="payment_status" class="input input-sm"><option value="">همه</option>@foreach(['unpaid' => 'پرداخت‌نشده', 'pending' => 'در انتظار', 'paid' => 'پرداخت‌شده', 'refunded' => 'بازپرداخت‌شده'] as $k => $v)<option value="{{ $k }}" @selected(request('payment_status') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="label text-xs mb-1" for="from">از تاریخ</label><input id="from" type="date" name="from" value="{{ request('from') }}" class="input input-sm" dir="ltr"></div>
        <div><label class="label text-xs mb-1" for="to">تا تاریخ</label><input id="to" type="date" name="to" value="{{ request('to') }}" class="input input-sm" dir="ltr"></div>
        <div class="flex gap-2 lg:col-span-6"><button class="btn btn-primary btn-sm">فیلتر</button><a href="{{ route('admin.orders.index') }}" class="btn btn-ghost btn-sm">پاک کردن</a></div>
    </form>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>شماره</th><th>مشتری</th><th>اقلام</th><th>مبلغ</th><th>وضعیت</th><th>پرداخت</th><th>تاریخ ثبت</th><th></th></tr></thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td><a href="{{ route('admin.orders.show', $order) }}" class="font-bold text-primary2" dir="ltr">{{ $order->order_number }}</a></td>
                            <td><p>{{ $order->billing_name ?: $order->user?->name }}</p><p class="text-xs text-muted" dir="ltr">{{ $order->billing_email ?: $order->user?->email }}</p></td>
                            <td>{{ fa_num($order->items_count) }}</td>
                            <td class="whitespace-nowrap">{{ toman($order->total) }}</td>
                            <td><span class="badge badge-primary">{{ $order->status_label }}</span></td>
                            <td><span class="badge {{ $order->payment_status === 'paid' ? 'badge-success' : ($order->payment_status === 'refunded' ? 'badge-info' : 'badge-warning') }}">{{ $order->payment_status_label }}</span></td>
                            <td class="text-xs text-muted whitespace-nowrap">{{ jalali_datetime($order->created_at) }}</td>
                            <td><a href="{{ route('admin.orders.show', $order) }}" class="btn btn-secondary btn-xs">مدیریت</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty-state"><p class="font-medium text-text">سفارشی یافت نشد.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
@endsection
