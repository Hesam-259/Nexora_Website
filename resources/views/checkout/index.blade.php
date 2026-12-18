@extends('layouts.public')

@section('content')
    <section class="container-x py-10 sm:py-14">
        <nav class="text-xs text-muted mb-4"><a href="{{ route('cart.index') }}" class="hover:text-text">سبد خرید</a><span class="mx-1.5">/</span><span>تکمیل سفارش</span></nav>
        <h1 class="text-2xl sm:text-3xl font-extrabold mb-7">تکمیل سفارش</h1>

        <form method="POST" action="{{ route('checkout.store') }}" class="grid gap-6 lg:grid-cols-[1fr_360px] items-start" novalidate>
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
            <div class="space-y-5">
                <div class="card p-6 space-y-4">
                    <h2 class="font-extrabold text-lg">اطلاعات خریدار</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="billing_name" class="label mb-1.5">نام و نام خانوادگی <span class="text-danger">*</span></label>
                            <input id="billing_name" name="billing_name" value="{{ old('billing_name', auth()->user()->name) }}" required class="input">
                            @error('billing_name')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="billing_phone" class="label mb-1.5">شماره تماس <span class="text-danger">*</span></label>
                            <input id="billing_phone" name="billing_phone" value="{{ old('billing_phone', auth()->user()->phone) }}" required class="input" dir="ltr" inputmode="tel">
                            @error('billing_phone')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="billing_email" class="label mb-1.5">ایمیل</label>
                            <input id="billing_email" type="email" name="billing_email" value="{{ old('billing_email', auth()->user()->email) }}" class="input" dir="ltr">
                            @error('billing_email')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                @if($requires_shipping)
                    @if($shipping_quote_required ?? false)
                        <div class="alert alert-warning text-sm leading-7">هزینه ارسال برای این سفارش هنوز تعیین نشده است. لطفاً پیش از ثبت سفارش برای دریافت پیش‌فاکتور ارسال با پشتیبانی تماس بگیرید.</div>
                    @endif
                    <div class="card p-6 space-y-4">
                        <h2 class="font-extrabold text-lg">نشانی ارسال</h2>
                        <p class="text-xs text-muted">این سفارش شامل محصول فیزیکی است و به نشانی ارسال نیاز دارد.</p>
                        @if($addresses->isNotEmpty())
                            <div class="space-y-2">
                                @foreach($addresses as $addr)
                                    <label class="flex items-start gap-3 rounded-xl border border-line p-4 cursor-pointer hover:border-primary/60 has-[:checked]:border-primary has-[:checked]:bg-surface2">
                                        <input type="radio" name="address_id" value="{{ $addr->id }}" class="checkbox mt-1" @checked($loop->first && ! old('address'))>
                                        <span class="text-sm">
                                            <span class="font-bold">{{ $addr->title ?: 'نشانی' }} — {{ $addr->recipient_name }} <bdi dir="ltr">{{ $addr->phone }}</bdi></span>
                                            <span class="block text-muted mt-1">{{ $addr->province }} {{ $addr->city }} — {{ $addr->address }} @if($addr->postal_code) (کدپستی: <bdi dir="ltr">{{ $addr->postal_code }}</bdi>)@endif</span>
                                        </span>
                                    </label>
                                @endforeach
                                <p class="text-xs text-muted">یا نشانی جدید را در فیلدهای زیر وارد کنید (در صورت انتخاب نشانی ذخیره‌شده، این فیلدها نادیده گرفته می‌شوند).</p>
                            </div>
                        @endif
                        <div class="grid gap-4 sm:grid-cols-2 pt-2">
                            <div>
                                <label for="recipient_name" class="label mb-1.5">نام گیرنده</label>
                                <input id="recipient_name" name="recipient_name" value="{{ old('recipient_name') }}" class="input">
                            </div>
                            <div>
                                <label for="shipping_phone" class="label mb-1.5">شماره تماس گیرنده</label>
                                <input id="shipping_phone" name="shipping_phone" value="{{ old('shipping_phone') }}" class="input" dir="ltr" inputmode="tel">
                            </div>
                            <div>
                                <label for="province" class="label mb-1.5">استان</label>
                                <input id="province" name="province" value="{{ old('province', auth()->user()->province) }}" class="input">
                            </div>
                            <div>
                                <label for="city" class="label mb-1.5">شهر</label>
                                <input id="city" name="city" value="{{ old('city', auth()->user()->city) }}" class="input">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="address" class="label mb-1.5">نشانی کامل</label>
                                <textarea id="address" name="address" rows="2" class="input">{{ old('address', auth()->user()->address) }}</textarea>
                            </div>
                            <div>
                                <label for="postal_code" class="label mb-1.5">کدپستی</label>
                                <input id="postal_code" name="postal_code" value="{{ old('postal_code', auth()->user()->postal_code) }}" class="input" dir="ltr">
                            </div>
                        </div>
                        @error('address_id')<p class="text-xs text-danger">{{ $message }}</p>@enderror
                        @error('recipient_name')<p class="text-xs text-danger">{{ $message }}</p>@enderror
                        @error('city')<p class="text-xs text-danger">{{ $message }}</p>@enderror
                        @error('address')<p class="text-xs text-danger">{{ $message }}</p>@enderror
                    </div>
                @endif

                <div class="card p-6 space-y-4">
                    <h2 class="font-extrabold text-lg">توضیحات سفارش</h2>
                    <div>
                        <label for="customer_note" class="label mb-1.5">توضیحات (اختیاری)</label>
                        <textarea id="customer_note" name="customer_note" rows="3" class="input" placeholder="نیازها یا سوالات خاص خود را بنویسید...">{{ old('customer_note') }}</textarea>
                    </div>
                </div>
            </div>

            <aside class="card-glass p-6 space-y-5 lg:sticky lg:top-24">
                <h2 class="font-extrabold text-lg">مرور سفارش</h2>
                <ul class="space-y-3 text-sm">
                    @foreach($items as $item)
                        <li class="flex justify-between gap-2">
                            <span class="min-w-0">
                                <span class="font-medium block truncate">{{ $item->product->name }}@if($item->plan) — {{ $item->plan->name }}@endif</span>
                                <span class="text-xs text-muted">تعداد: {{ fa_num($item->quantity) }}</span>
                            </span>
                            <span class="whitespace-nowrap">{{ toman($item->line_total) }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="divider"></div>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-muted">جمع اقلام</span><span>{{ toman($subtotal) }}</span></div>
                    @if($discount_total > 0)<div class="flex justify-between text-success"><span>تخفیف ({{ $discount->code }})</span><span>− {{ toman($discount_total) }}</span></div>@endif
                    @if($requires_shipping)<div class="flex justify-between"><span class="text-muted">هزینه ارسال</span><span>{{ ($shipping_quote_required ?? false) ? 'نیاز به استعلام' : toman($shipping_total) }}</span></div>@endif
                    <div class="flex justify-between text-base font-extrabold"><span>مبلغ نهایی</span><span class="text-primary2">{{ toman($total) }}</span></div>
                </div>
                <div class="alert alert-warning text-xs leading-6">
                    <strong>پرداخت آنلاین فعال نیست.</strong> با ثبت این فرم، سفارش شما با وضعیت «در انتظار تأیید» ثبت می‌شود. کارشناسان Nexora برای هماهنگی پرداخت با شما تماس می‌گیرند. هیچ مبلغی در این مرحله به‌صورت آنلاین دریافت نمی‌شود.
                    @if(setting('payment_instructions'))<br>{{ setting('payment_instructions') }}@endif
                </div>
                <button type="submit" class="btn btn-primary w-full btn-lg">ثبت سفارش</button>
                <a href="{{ route('cart.index') }}" class="btn btn-ghost btn-sm w-full">بازگشت به سبد خرید</a>
            </aside>
        </form>
    </section>
@endsection
