@extends('layouts.public')

@section('content')
    <section class="container-x py-10 sm:py-14 max-w-4xl">
        <div class="card-glass p-6 sm:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <span class="badge {{ $order->payment_status === 'paid' ? 'badge-success' : 'badge-warning' }}">{{ $order->payment_status_label }}</span>
                    <h1 class="mt-3 text-2xl font-extrabold">سفارش ثبت شد</h1>
                    <p class="mt-1 text-sm text-muted">شماره سفارش: <bdi dir="ltr" class="font-bold text-text">{{ $order->order_number }}</bdi></p>
                </div>
                <div class="text-sm text-muted">
                    <p>تاریخ ثبت: {{ jalali_datetime($order->created_at) }}</p>
                    <p>وضعیت: <span class="badge badge-primary">{{ $order->status_label }}</span></p>
                </div>
            </div>

            @if($order->payment_status !== 'paid')
                <div class="alert alert-warning mt-6 text-sm leading-7">
                    <strong>پرداخت آنلاین در حال حاضر فعال نیست.</strong> سفارش شما به‌صورت درخواست خرید ثبت شده است. کارشناسان Nexora برای هماهنگی پرداخت و تحویل با شما تماس می‌گیرند. پس از ثبت پرداخت تأییدشده، لایسنس‌ها صادر و فایل‌ها در مرکز دانلود در دسترس قرار می‌گیرند.
                    @if(setting('payment_instructions'))<br>{{ setting('payment_instructions') }}@endif
                </div>
                @if($onlineEnabled)
                    <form method="POST" action="{{ route('checkout.pay', $order) }}" class="mt-4">
                        @csrf
                        <input type="hidden" name="gateway" value="zarinpal">
                        <button class="btn btn-primary">پرداخت آنلاین با زرین‌پال</button>
                    </form>
                @endif
            @else
                <div class="alert alert-success mt-6 text-sm leading-7">
                    پرداخت این سفارش ثبت شده است. @if(! $order->requires_shipping) لایسنس‌ها و فایل‌های شما در پنل کاربری در دسترس هستند. @else سفارش شما در حال آماده‌سازی برای ارسال است. @endif
                </div>
            @endif

            <div class="mt-7 overflow-x-auto rounded-xl border border-line">
                <table class="table">
                    <thead><tr><th>محصول</th><th>تعداد</th><th>قیمت</th></tr></thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>
                                    <span class="font-medium">{{ $item->name }}</span>
                                    @if($item->license && $order->payment_status === 'paid')<span class="block text-xs text-muted mt-1">لایسنس: <bdi dir="ltr">{{ $item->license->license_key }}</bdi></span>@endif
                                </td>
                                <td>{{ fa_num($item->quantity) }}</td>
                                <td>{{ toman($item->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex justify-end">
                <div class="w-full sm:w-72 space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-muted">جمع اقلام</span><span>{{ toman($order->subtotal) }}</span></div>
                    @if($order->discount_total > 0)<div class="flex justify-between text-success"><span>تخفیف</span><span>− {{ toman($order->discount_total) }}</span></div>@endif
                    <div class="divider"></div>
                    <div class="flex justify-between font-extrabold text-base"><span>مبلغ کل</span><span class="text-primary2">{{ toman($order->total) }}</span></div>
                </div>
            </div>

            <div class="mt-7 flex flex-wrap gap-2">
                <a href="{{ route('dashboard.orders.show', $order) }}" class="btn btn-primary">مشاهده سفارش در پنل کاربری</a>
                <a href="{{ route('products.index') }}" class="btn btn-secondary">ادامه خرید</a>
                <a href="{{ route('contact') }}" class="btn btn-ghost">تماس با پشتیبانی</a>
            </div>
        </div>
    </section>
@endsection
