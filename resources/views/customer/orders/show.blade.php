@extends('layouts.customer')

@section('content')
    <div class="mb-4"><a href="{{ route('dashboard.orders.index') }}" class="text-sm text-muted hover:text-text">→ بازگشت به سفارش‌ها</a></div>

    @if(in_array($order->payment_status, ['unpaid', 'pending'], true) && $order->status !== 'cancelled')
        <div class="alert alert-warning mb-5 text-sm leading-7">
            <strong>پرداخت آنلاین فعلاً فعال نیست.</strong> این سفارش در انتظار تأیید و هماهنگی پرداخت است. کارشناسان Nexora با شما تماس می‌گیرند. تا زمان ثبت پرداخت تأییدشده، لایسنس و دسترسی دانلود صادر نمی‌شود.
            <form method="POST" action="{{ route('checkout.pay', $order) }}" class="mt-2">@csrf<input type="hidden" name="gateway" value="zarinpal"><button class="btn btn-secondary btn-xs">تلاش برای پرداخت آنلاین</button></form>
        </div>
    @elseif($order->payment_status === 'refunded')
        <div class="alert alert-warning mb-5 text-sm leading-7">این سفارش به‌طور کامل بازپرداخت شده است.</div>
    @elseif($order->payment_status === 'partially_refunded')
        <div class="alert alert-warning mb-5 text-sm leading-7">بخشی از مبلغ این سفارش بازپرداخت شده است. اقلام باقی‌مانده طبق روند عادی ارسال و پشتیبانی می‌شوند.</div>
    @endif

    <div class="grid gap-5 lg:grid-cols-[1fr_320px] items-start">
        <div class="space-y-5">
            <div class="card overflow-hidden">
                <div class="p-5 border-b border-line flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-bold">اقلام سفارش</h2>
                        <p class="text-xs text-muted mt-1">ثبت: {{ jalali_datetime($order->created_at) }}</p>
                    </div>
                    <span class="badge badge-primary">{{ $order->status_label }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>محصول</th><th>تعداد</th><th>قیمت واحد</th><th>جمع</th></tr></thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr>
                                    <td>
                                        <p class="font-medium">{{ $item->name }}</p>
                                        @if($item->license)
                                            <p class="text-xs text-muted mt-1">لایسنس: <bdi dir="ltr" class="font-bold text-text">{{ $item->license->license_key }}</bdi> <button type="button" class="btn btn-ghost btn-xs" data-copy="{{ $item->license->license_key }}">کپی</button></p>
                                        @endif
                                    </td>
                                    <td>{{ fa_num($item->quantity) }}</td>
                                    <td>{{ toman($item->unit_price) }}</td>
                                    <td>{{ toman($item->total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-5 border-t border-line flex justify-end">
                    <div class="w-full sm:w-72 space-y-2 text-sm">
                        <div class="flex justify-between"><span class="text-muted">جمع اقلام</span><span>{{ toman($order->subtotal) }}</span></div>
                        @if($order->discount_total > 0)<div class="flex justify-between text-success"><span>تخفیف</span><span>− {{ toman($order->discount_total) }}</span></div>@endif
                        <div class="flex justify-between"><span class="text-muted">ارسال</span><span>{{ $order->shipping_total > 0 ? toman($order->shipping_total) : '—' }}</span></div>
                        <div class="divider"></div>
                        <div class="flex justify-between font-extrabold text-base"><span>مبلغ کل</span><span class="text-primary2">{{ toman($order->total) }}</span></div>
                    </div>
                </div>
            </div>

            @if($order->shipments->isNotEmpty())
                <div class="card p-5">
                    <h2 class="font-bold mb-4">اطلاعات ارسال</h2>
                    <div class="space-y-3">
                        @foreach($order->shipments as $shipment)
                            <div class="rounded-xl border border-line p-4 text-sm" style="background: var(--surface-2);">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-bold">{{ ['pending' => 'در انتظار', 'preparing' => 'در حال آماده‌سازی', 'shipped' => 'ارسال‌شده', 'delivered' => 'تحویل‌شده', 'returned' => 'مرجوع‌شده'][$shipment->status] ?? $shipment->status }}</span>
                                    <span class="text-xs text-muted">{{ jalali($shipment->created_at) }}</span>
                                </div>
                                <p class="mt-2 text-muted">شرکت حمل: {{ $shipment->carrier ?: '—' }} @if($shipment->tracking_code) — کد رهگیری: <bdi dir="ltr">{{ $shipment->tracking_code }}</bdi> @endif</p>
                                @if($shipment->notes)<p class="mt-1 text-xs text-muted">{{ $shipment->notes }}</p>@endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($order->canRequestReturn())
                <div class="card p-5">
                    <h2 class="font-bold mb-3">درخواست بازگشت کالا</h2>
                    @foreach($order->returnRequests as $ret)
                        <div class="rounded-xl border border-line p-4 text-sm mb-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="badge badge-primary">{{ ['requested' => 'ثبت‌شده', 'approved' => 'تأییدشده', 'rejected' => 'ردشده', 'received' => 'دریافت‌شده', 'refund_awaiting' => 'در انتظار بازپرداخت', 'refunded' => 'بازپرداخت‌شده'][$ret->status] ?? $ret->status }}</span>
                                <span class="text-xs text-muted">{{ jalali($ret->created_at) }}</span>
                            </div>
                            <p class="mt-2 text-muted leading-7">{{ $ret->reason }}</p>
                            @if($ret->refund_amount !== null)<p class="mt-1 text-xs">مبلغ بازپرداخت: {{ toman($ret->refund_amount) }}</p>@endif
                        </div>
                    @endforeach
                    @if($order->returnRequests->whereIn('status', ['requested', 'approved', 'received', 'refund_awaiting'])->isEmpty())
                        <form method="POST" action="{{ route('dashboard.orders.return', $order) }}" class="space-y-3">
                            @csrf
                            <textarea name="reason" rows="3" class="input" placeholder="دلیل درخواست بازگشت را توضیح دهید..." required>{{ old('reason') }}</textarea>
                            @error('reason')<p class="text-xs text-danger">{{ $message }}</p>@enderror
                            <button class="btn btn-secondary btn-sm">ثبت درخواست بازگشت</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>

        <aside class="space-y-4 lg:sticky lg:top-24">
            <div class="card p-5 text-sm space-y-3">
                <h2 class="font-bold">اطلاعات سفارش</h2>
                <div class="flex justify-between gap-2"><span class="text-muted">شماره سفارش</span><bdi dir="ltr" class="font-bold">{{ $order->order_number }}</bdi></div>
                <div class="flex justify-between gap-2"><span class="text-muted">وضعیت پرداخت</span><span class="badge {{ $order->payment_status === 'paid' ? 'badge-success' : (in_array($order->payment_status, ['partially_refunded', 'refunded'], true) ? 'badge-info' : 'badge-warning') }}">{{ $order->payment_status_label }}</span></div>
                @if($order->placed_at)<div class="flex justify-between gap-2"><span class="text-muted">تاریخ ثبت</span><span>{{ jalali($order->placed_at) }}</span></div>@endif
                @if($order->paid_at)<div class="flex justify-between gap-2"><span class="text-muted">تاریخ پرداخت</span><span>{{ jalali($order->paid_at) }}</span></div>@endif
                <div class="divider"></div>
                <h3 class="font-bold">خریدار</h3>
                <p>{{ $order->billing_name }}</p>
                <p class="text-muted" dir="ltr">{{ $order->billing_phone }}</p>
                <p class="text-muted" dir="ltr">{{ $order->billing_email }}</p>
                @if($order->customer_note)<div class="divider"></div><p class="text-muted text-xs leading-6">{{ $order->customer_note }}</p>@endif
            </div>
            @if($order->payments->isNotEmpty())
                <div class="card p-5 text-sm">
                    <h2 class="font-bold mb-3">سوابق پرداخت</h2>
                    @foreach($order->payments as $p)
                        <div class="flex items-center justify-between gap-2 py-2 border-b border-line last:border-0">
                            <div>
                                <p class="font-medium">{{ ['manual' => 'هماهنگی دستی', 'bank_transfer' => 'کارت به کارت / بانکی', 'zarinpal' => 'زرین‌پال', 'other' => 'سایر'][$p->provider] ?? $p->provider }}</p>
                                @if($p->provider_ref)<p class="text-xs text-muted">مرجع: <bdi dir="ltr">{{ $p->provider_ref }}</bdi></p>@endif
                            </div>
                            <span class="badge {{ $p->status === 'verified' ? 'badge-success' : ($p->status === 'pending' ? 'badge-warning' : 'badge-muted') }}">{{ ['pending' => 'در انتظار', 'verified' => 'تأییدشده', 'failed' => 'ناموفق', 'cancelled' => 'لغوشده', 'refunded' => 'بازپرداخت', 'duplicate_charge' => 'در حال بررسی', 'manual_review' => 'در حال بررسی', 'duplicate' => 'بررسی‌شده'][$p->status] ?? $p->status }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
            @if($order->invoice)
                <div class="card p-5 text-sm flex items-center justify-between gap-2">
                    <div><p class="font-bold">فاکتور</p><p class="text-xs text-muted mt-1" dir="ltr">{{ $order->invoice->invoice_number }}</p></div>
                    <a href="{{ route('dashboard.invoices') }}" class="btn btn-secondary btn-xs">مشاهده</a>
                </div>
            @endif
            <a href="{{ route('dashboard.tickets.create') }}" class="btn btn-ghost btn-sm w-full">درباره این سفارش تیکت بزنید</a>
        </aside>
    </div>
@endsection
