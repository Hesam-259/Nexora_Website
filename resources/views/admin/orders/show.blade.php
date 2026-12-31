@extends('layouts.admin')

@section('content')
    @php $canManage = auth()->user()->hasPermission('orders.manage'); @endphp
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">سفارش <bdi dir="ltr">{{ $order->order_number }}</bdi></h1>
            <p class="text-sm text-muted mt-1">ثبت: {{ jalali_datetime($order->created_at) }} — مشتری: {{ $order->user?->name }} (<bdi dir="ltr">{{ $order->user?->email }}</bdi>)</p>
        </div>
        <a href="{{ route('admin.orders.index') }}" class="btn btn-ghost btn-sm">→ بازگشت به سفارش‌ها</a>
    </div>

    @if(in_array($order->payment_status, ['unpaid', 'pending'], true))
        <div class="alert alert-warning mb-5 text-sm leading-7">این سفارش پرداخت‌نشده است. تا زمانی که پرداخت تأییدشده ثبت نشود، لایسنس صادر نمی‌شود و هیچ تغییر وضعیتی به «پرداخت‌شده» بدون مرجع معتبر پذیرفته نمی‌شود.</div>
    @elseif($order->payment_status === 'refunded')
        <div class="alert alert-warning mb-5 text-sm leading-7">این سفارش به‌طور کامل بازپرداخت شده و در وضعیت نهایی قرار دارد.</div>
    @endif

    <div class="grid gap-5 xl:grid-cols-[1fr_380px] items-start">
        <div class="space-y-5">
            <div class="card overflow-hidden">
                <div class="p-5 border-b border-line font-bold">اقلام سفارش</div>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>محصول</th><th>نوع</th><th>تعداد</th><th>قیمت واحد</th><th>جمع</th><th>بازپرداخت‌شده</th><th>باقی‌مانده</th><th>لایسنس</th></tr></thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr>
                                    <td><p class="font-medium">{{ $item->name }}</p><p class="text-xs text-muted mt-0.5" dir="ltr">{{ $item->sku }}</p></td>
                                    <td><span class="badge badge-muted">{{ config('nexora.product_types.'.$item->type, $item->type) }}</span></td>
                                    <td>{{ fa_num($item->quantity) }}</td>
                                    <td>{{ toman($item->unit_price) }}</td>
                                    <td>{{ toman($item->total) }}</td>
                                    <td>{{ fa_num($item->refundedQuantity()) }} از {{ fa_num($item->quantity) }}</td>
                                    <td>{{ fa_num($item->remainingRefundableQuantity()) }}</td>
                                    <td>
                                        @if($item->license)
                                            <a href="{{ route('admin.licenses.show', $item->license) }}" class="text-xs font-bold text-primary2" dir="ltr">{{ $item->license->license_key }}</a>
                                        @else — @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-5 border-t border-line flex justify-end">
                    <div class="w-full sm:w-72 space-y-2 text-sm">
                        <div class="flex justify-between"><span class="text-muted">جمع اقلام</span><span>{{ toman($order->subtotal) }}</span></div>
                        <div class="flex justify-between"><span class="text-muted">تخفیف {{ $order->discount_code ? '('.$order->discount_code.')' : '' }}</span><span>− {{ toman($order->discount_total) }}</span></div>
                        <div class="flex justify-between"><span class="text-muted">ارسال</span><span>{{ toman($order->shipping_total) }}</span></div>
                        <div class="divider"></div>
                        <div class="flex justify-between font-extrabold text-base"><span>مبلغ کل</span><span class="text-primary2">{{ toman($order->total) }}</span></div>
                    </div>
                </div>
            </div>

            <div class="card p-5">
                <h2 class="font-bold mb-3">اطلاعات خریدار و ارسال</h2>
                <div class="grid gap-4 sm:grid-cols-2 text-sm">
                    <div><p class="text-xs text-muted">نام خریدار</p><p class="font-medium mt-1">{{ $order->billing_name }}</p></div>
                    <div><p class="text-xs text-muted">تلفن</p><p class="font-medium mt-1" dir="ltr">{{ $order->billing_phone }}</p></div>
                    <div><p class="text-xs text-muted">ایمیل</p><p class="font-medium mt-1" dir="ltr">{{ $order->billing_email }}</p></div>
                    <div><p class="text-xs text-muted">نیاز به ارسال فیزیکی</p><p class="mt-1"><span class="badge {{ $order->requires_shipping ? 'badge-warning' : 'badge-muted' }}">{{ $order->requires_shipping ? 'بله' : 'خیر (دیجیتال)' }}</span></p></div>
                </div>
                @if($order->shipping_address)
                    <div class="mt-4 rounded-xl border border-line p-4 text-sm" style="background: var(--surface-2);">
                        <p class="text-xs text-muted mb-1">نشانی ارسال</p>
                        <p class="font-medium">{{ $order->shipping_address['recipient_name'] ?? '' }} — <bdi dir="ltr">{{ $order->shipping_address['phone'] ?? '' }}</bdi></p>
                        <p class="text-muted mt-1 leading-7">{{ $order->shipping_address['province'] ?? '' }} {{ $order->shipping_address['city'] ?? '' }} — {{ $order->shipping_address['address'] ?? '' }} @if(! empty($order->shipping_address['postal_code'])) (کدپستی: {{ $order->shipping_address['postal_code'] }})@endif</p>
                    </div>
                @endif
                @if($order->customer_note)<div class="mt-4 text-sm"><p class="text-xs text-muted">توضیحات مشتری</p><p class="mt-1 leading-7">{{ $order->customer_note }}</p></div>@endif
            </div>

            <div class="card p-5">
                <h2 class="font-bold mb-3">سوابق پرداخت</h2>
                @forelse($order->payments as $payment)
                    <div class="flex flex-wrap items-center justify-between gap-2 py-2.5 border-b border-line last:border-0 text-sm">
                        <div>
                            <p class="font-medium">{{ ['manual' => 'هماهنگی دستی', 'bank_transfer' => 'انتقال بانکی', 'zarinpal' => 'زرین‌پال', 'other' => 'سایر'][$payment->provider] ?? $payment->provider }} — {{ toman($payment->amount) }}</p>
                            <p class="text-xs text-muted mt-0.5">مرجع: <bdi dir="ltr">{{ $payment->provider_ref ?: '—' }}</bdi> @if($payment->ref_id) — مرجع تأیید: <bdi dir="ltr">{{ $payment->ref_id }}</bdi>@endif @if($payment->verified_at) — تأیید: {{ jalali_datetime($payment->verified_at) }}@endif</p>
                            @if($payment->settlement_error)
                                <p class="text-xs text-danger mt-0.5">وضعیت بررسی: <bdi dir="ltr">{{ $payment->settlement_error }}</bdi></p>
                            @endif
                        </div>
                        <span class="badge {{ $payment->status === 'verified' ? 'badge-success' : (in_array($payment->status, ['pending', 'duplicate_charge', 'manual_review'], true) ? 'badge-warning' : 'badge-muted') }}">{{ ['pending' => 'در انتظار', 'verified' => 'تأییدشده', 'verified_pending_settlement' => 'تأیید درگاه، در انتظار تسویه', 'failed' => 'ناموفق', 'cancelled' => 'لغوشده', 'refunded' => 'بازپرداخت', 'duplicate' => 'تکراری (بررسی‌شده)', 'duplicate_charge' => 'پرداخت اضافی — در انتظار بررسی', 'manual_review' => 'نیازمند بررسی دستی'][$payment->status] ?? $payment->status }}</span>
                    </div>
                    @if($canManage && ($payment->status === 'duplicate_charge' || ($payment->status === 'verified_pending_settlement' && $payment->settlement_error === 'duplicate_payment_for_paid_order')))
                        <form method="POST" action="{{ route('admin.orders.duplicate.resolve', [$order, $payment]) }}" class="grid gap-2 sm:grid-cols-4 items-end w-full mt-2 pt-2 border-t border-line" data-confirm="آیا از ثبت نتیجه بررسی پرداخت تکراری مطمئن هستید؟">
                            @csrf
                            <div><label class="label text-xs mb-1">اقدام</label><select name="action" class="input input-sm"><option value="refunded">ثبت بازپرداخت پرداخت اضافی</option><option value="dismissed">بستن بررسی بدون بازپرداخت</option></select></div>
                            <div><label class="label text-xs mb-1">شماره مرجع بازپرداخت</label><input name="reference" class="input input-sm" dir="ltr" placeholder="برای بازپرداخت الزامی"></div>
                            <div><label class="label text-xs mb-1">یادداشت مدیر</label><input name="note" class="input input-sm" placeholder="برای بستن بررسی الزامی"></div>
                            <div><button class="btn btn-secondary btn-sm">ثبت نتیجه بررسی</button></div>
                        </form>
                    @endif
                @empty
                    <p class="text-sm text-muted">پرداختی ثبت نشده است.</p>
                @endforelse
            </div>

            @if($order->requires_shipping)
                <div class="card p-5">
                    <h2 class="font-bold mb-3">ارسال و تحویل</h2>
                    @foreach($order->shipments as $shipment)
                        <div class="rounded-xl border border-line p-4 text-sm mb-3">
                            <div class="flex flex-wrap justify-between gap-2"><span class="font-bold">{{ ['pending' => 'در انتظار', 'preparing' => 'در حال آماده‌سازی', 'shipped' => 'ارسال‌شده', 'delivered' => 'تحویل‌شده', 'returned' => 'مرجوع‌شده'][$shipment->status] ?? $shipment->status }}</span><span class="text-xs text-muted">{{ jalali_datetime($shipment->created_at) }}</span></div>
                            <p class="text-muted mt-1">حمل: {{ $shipment->carrier ?: '—' }} — کد رهگیری: <bdi dir="ltr">{{ $shipment->tracking_code ?: '—' }}</bdi></p>
                        </div>
                    @endforeach
                    @if($canManage)
                        <form method="POST" action="{{ route('admin.orders.shipments.store', $order) }}" class="grid gap-3 sm:grid-cols-2 pt-2">
                            @csrf
                            <div><label class="label text-xs mb-1" for="carrier">شرکت حمل</label><input id="carrier" name="carrier" class="input input-sm"></div>
                            <div><label class="label text-xs mb-1" for="tracking_code">کد رهگیری</label><input id="tracking_code" name="tracking_code" class="input input-sm" dir="ltr"></div>
                            <div><label class="label text-xs mb-1" for="ship_status">وضعیت</label><select id="ship_status" name="status" class="input input-sm">@foreach(['pending' => 'در انتظار', 'preparing' => 'در حال آماده‌سازی', 'shipped' => 'ارسال‌شده', 'delivered' => 'تحویل‌شده', 'returned' => 'مرجوع‌شده'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                            <div><label class="label text-xs mb-1" for="ship_notes">توضیحات</label><input id="ship_notes" name="notes" class="input input-sm"></div>
                            <div class="sm:col-span-2"><button class="btn btn-secondary btn-sm">ثبت اطلاعات ارسال</button></div>
                        </form>
                    @endif
                </div>
            @endif

            @if($canManage && in_array($order->payment_status, ['paid', 'partially_refunded'], true) && $refundableRemaining > 0)
                <div class="card p-5">
                    <h2 class="font-bold mb-1">ثبت بازپرداخت</h2>
                    <p class="text-xs text-muted mb-4 leading-6">مبلغ قابل بازپرداخت باقی‌مانده: <span class="font-bold">{{ toman($refundableRemaining) }}</span>. برای بازپرداخت جزئی فقط اقلام موردنظر را انتخاب کنید. برای بازپرداخت کامل کل مبلغ باقی‌مانده، همه اقلام باقی‌مانده به‌صورت خودکار در نظر گرفته می‌شوند.</p>
                    <form method="POST" action="{{ route('admin.orders.refund', $order) }}" class="space-y-4" data-refund-form>
                        @csrf
                        @include('admin.orders._refund_items', ['order' => $order])
                        <p class="text-xs text-muted">جمع مبلغ اقلام انتخاب‌شده: <span class="font-bold" data-refund-total-display>۰</span> تومان</p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="label text-xs mb-1" for="refund_amount">مبلغ کل بازپرداخت (تومان) *</label>
                                <input id="refund_amount" name="refund_amount" type="number" min="1" max="{{ $refundableRemaining }}" value="{{ old('refund_amount') }}" required class="input input-sm" dir="ltr">
                            </div>
                            <div>
                                <label class="label text-xs mb-1" for="refund_reference">شماره مرجع بازپرداخت *</label>
                                <input id="refund_reference" name="refund_reference" value="{{ old('refund_reference') }}" required class="input input-sm" dir="ltr">
                            </div>
                            <div>
                                <label class="label text-xs mb-1" for="refund_reason">دلیل (اختیاری)</label>
                                <input id="refund_reason" name="reason" value="{{ old('reason') }}" class="input input-sm">
                            </div>
                            <div>
                                <label class="label text-xs mb-1" for="refund_notes">یادداشت مدیر (اختیاری)</label>
                                <input id="refund_notes" name="notes" value="{{ old('notes') }}" class="input input-sm">
                            </div>
                        </div>
                        <button class="btn btn-primary btn-sm">ثبت بازپرداخت</button>
                    </form>
                </div>
            @endif

            @if($order->returnRequests->isNotEmpty())
                <div class="card p-5">
                    <h2 class="font-bold mb-3">درخواست‌های بازگشت کالا</h2>
                    @foreach($order->returnRequests as $ret)
                        <div class="rounded-xl border border-line p-4 text-sm mb-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2"><span class="font-bold">درخواست #{{ fa_num($ret->id) }}</span><span class="badge badge-primary">{{ ['requested' => 'ثبت‌شده', 'approved' => 'تأییدشده', 'rejected' => 'ردشده', 'received' => 'دریافت‌شده', 'refund_awaiting' => 'در انتظار بازپرداخت', 'refunded' => 'بازپرداخت‌شده'][$ret->status] ?? $ret->status }}</span></div>
                            <p class="text-muted leading-7">{{ $ret->reason }}</p>
                            @if($canManage)
                                @if($ret->status !== 'refunded')
                                    <form method="POST" action="{{ route('admin.orders.returns.update', [$order, $ret->id]) }}" class="grid gap-3 sm:grid-cols-4 mt-3 items-end" data-refund-form>
                                        @csrf @method('PUT')
                                        <div><label class="label text-xs mb-1">وضعیت</label><select name="status" class="input input-sm">@foreach(['requested' => 'ثبت‌شده', 'approved' => 'تأییدشده', 'rejected' => 'ردشده', 'received' => 'دریافت‌شده', 'refund_awaiting' => 'در انتظار بازپرداخت', 'refunded' => 'بازپرداخت‌شده'] as $k => $v)<option value="{{ $k }}" @selected($ret->status === $k)>{{ $v }}</option>@endforeach</select></div>
                                        <div><label class="label text-xs mb-1">مبلغ بازپرداخت (تومان)</label><input name="refund_amount" type="number" min="0" value="{{ $ret->refund_amount }}" class="input input-sm" dir="ltr"></div>
                                        <div><label class="label text-xs mb-1">شماره مرجع بازپرداخت</label><input name="refund_reference" class="input input-sm" dir="ltr" placeholder="برای وضعیت بازپرداخت الزامی"></div>
                                        <div class="sm:col-span-3"><label class="label text-xs mb-1">یادداشت مدیر</label><input name="admin_note" value="{{ $ret->admin_note }}" class="input input-sm"></div>
                                        <div class="sm:col-span-4">@include('admin.orders._refund_items', ['order' => $order])</div>
                                        <div class="sm:col-span-4"><label class="flex items-center gap-2 text-xs"><input type="checkbox" name="restock" value="1" class="checkbox"> کالای فیزیکی مرجوعی سالم است و پس از «دریافت‌شده» به موجودی اضافه شود</label></div>
                                        <div class="sm:col-span-4"><p class="text-xs text-muted mb-2">جمع مبلغ اقلام انتخاب‌شده: <span class="font-bold" data-refund-total-display>۰</span> تومان</p><button class="btn btn-secondary btn-sm">به‌روزرسانی بازگشت</button></div>
                                    </form>
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <aside class="space-y-5 xl:sticky xl:top-24">
            @if($canManage)
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="card p-5 space-y-3">
                    @csrf @method('PUT')
                    <h2 class="font-bold">تغییر وضعیت سفارش</h2>
                    <div><label class="label text-xs mb-1" for="status">وضعیت</label><select id="status" name="status" class="input input-sm">@foreach(config('nexora.order_statuses') as $k => $v)@continue(in_array($k, ['paid', 'partially_refunded'], true) || ($k === 'refunded' && $order->payment_status !== 'refunded'))<option value="{{ $k }}" @selected($order->status === $k)>{{ $v }}</option>@endforeach</select></div>
                    <div><label class="label text-xs mb-1" for="admin_note">یادداشت مدیر (اختیاری)</label><textarea id="admin_note" name="admin_note" rows="2" class="input input-sm">{{ $order->admin_note }}</textarea></div>
                    <button class="btn btn-primary btn-sm w-full">ذخیره وضعیت</button>
                </form>

                @if(in_array($order->payment_status, ['unpaid', 'pending'], true))
                    <form method="POST" action="{{ route('admin.orders.paid', $order) }}" class="card p-5 space-y-3" data-confirm="آیا از ثبت پرداخت تأییدشده با مرجع واردشده مطمئن هستید؟ این عمل لایسنس‌ها را صادر می‌کند.">
                        @csrf
                        <h2 class="font-bold">ثبت پرداخت تأییدشده</h2>
                        <p class="text-xs text-muted leading-6">فقط زمانی استفاده کنید که پرداخت واقعاً دریافت و در صورت‌حساب بانکی یا درگاه تأیید شده باشد. مرجع پرداخت الزامی است.</p>
                        <div><label class="label text-xs mb-1" for="provider">روش پرداخت</label><select id="provider" name="provider" class="input input-sm"><option value="manual">هماهنگی دستی</option><option value="bank_transfer">انتقال بانکی / کارت به کارت</option><option value="zarinpal">زرین‌پال</option><option value="other">سایر</option></select></div>
                        <div><label class="label text-xs mb-1" for="reference">شماره پیگیری / مرجع پرداخت *</label><input id="reference" name="reference" required class="input input-sm" dir="ltr"></div>
                        <div><label class="label text-xs mb-1" for="pay_note">توضیح (اختیاری)</label><input id="pay_note" name="note" class="input input-sm"></div>
                        <button class="btn btn-primary btn-sm w-full">ثبت پرداخت و صدور لایسنس</button>
                    </form>
                @endif
            @endif

            <div class="card p-5 text-sm space-y-3">
                <h2 class="font-bold">خلاصه</h2>
                <div class="flex justify-between gap-2"><span class="text-muted">وضعیت سفارش</span><span class="badge badge-primary">{{ $order->status_label }}</span></div>
                <div class="flex justify-between gap-2"><span class="text-muted">وضعیت پرداخت</span><span class="badge {{ $order->payment_status === 'paid' ? 'badge-success' : (in_array($order->payment_status, ['partially_refunded', 'refunded'], true) ? 'badge-info' : 'badge-warning') }}">{{ $order->payment_status_label }}</span></div>
                <div class="flex justify-between gap-2"><span class="text-muted">مبلغ کل</span><span class="font-extrabold">{{ toman($order->total) }}</span></div>
                @if($order->invoice)<div class="flex justify-between gap-2"><span class="text-muted">فاکتور</span><bdi dir="ltr">{{ $order->invoice->invoice_number }}</bdi></div>@endif
                @if($order->paid_at)<div class="flex justify-between gap-2"><span class="text-muted">تاریخ پرداخت</span><span>{{ jalali($order->paid_at) }}</span></div>@endif
                @if($order->completed_at)<div class="flex justify-between gap-2"><span class="text-muted">تاریخ تکمیل</span><span>{{ jalali($order->completed_at) }}</span></div>@endif
            </div>
        </aside>
    </div>
@endsection
