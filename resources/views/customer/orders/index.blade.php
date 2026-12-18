@extends('layouts.customer')

@section('content')
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table table-responsive-stack">
                <thead><tr><th>شماره سفارش</th><th>تاریخ</th><th>مبلغ</th><th>وضعیت سفارش</th><th>وضعیت پرداخت</th><th></th></tr></thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td data-label="شماره سفارش"><bdi dir="ltr" class="font-bold">{{ $order->order_number }}</bdi></td>
                            <td data-label="تاریخ">{{ jalali($order->created_at) }}</td>
                            <td data-label="مبلغ">{{ toman($order->total) }}</td>
                            <td data-label="وضعیت سفارش"><span class="badge badge-primary">{{ $order->status_label }}</span></td>
                            <td data-label="وضعیت پرداخت"><span class="badge {{ $order->payment_status === 'paid' ? 'badge-success' : ($order->payment_status === 'refunded' ? 'badge-info' : 'badge-warning') }}">{{ $order->payment_status_label }}</span></td>
                            <td><a href="{{ route('dashboard.orders.show', $order) }}" class="btn btn-secondary btn-xs">جزئیات</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><p class="font-medium text-text">هنوز سفارشی ثبت نکرده‌اید.</p><a href="{{ route('products.index') }}" class="btn btn-primary btn-sm mt-3">مشاهده محصولات</a></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
@endsection
