@extends('layouts.public')

@section('content')
    <section class="container-x py-10 sm:py-14">
        <nav class="text-xs text-muted mb-4"><a href="{{ route('home') }}" class="hover:text-text">خانه</a><span class="mx-1.5">/</span><span>سبد خرید</span></nav>
        <h1 class="text-2xl sm:text-3xl font-extrabold mb-7">سبد خرید</h1>

        @if(! empty($price_changes ?? []))
            <div class="alert alert-warning mb-5 text-sm leading-7" role="status">
                قیمت برخی از اقلام سبد خرید به‌روزرسانی شد و مبلغ نهایی بر اساس قیمت‌های فعلی محاسبه شده است.
            </div>
        @endif
        @if(! empty($issues ?? []))
            <div class="alert alert-error mb-5 text-sm leading-7" role="alert">
                برخی از محصولات سبد خرید در حال حاضر قابل خرید نیستند. لطفاً آن‌ها را حذف کنید یا تعداد را به موجودی قابل خرید کاهش دهید.
            </div>
        @endif
        @if(session('cart_merge_notices'))
            <div class="alert alert-warning mb-5 text-sm leading-7" role="status">
                @foreach((array) session('cart_merge_notices') as $notice)
                    <p>{{ $notice }}</p>
                @endforeach
            </div>
        @endif

        @if($items->isEmpty())
            <div class="card empty-state py-16">
                <x-icon name="cart" class="w-12 h-12 opacity-50" />
                <p class="mt-3 font-bold text-text">سبد خرید شما خالی است.</p>
                <p class="text-sm mt-1">محصولات Nexora را ببینید و مورد دلخواه خود را اضافه کنید.</p>
                <a href="{{ route('products.index') }}" class="btn btn-primary mt-5">مشاهده محصولات</a>
            </div>
        @else
            <div class="grid gap-6 lg:grid-cols-[1fr_360px] items-start">
                <div class="space-y-3">
                    @foreach($items as $item)
                        <div class="card p-4 sm:p-5 flex flex-col sm:flex-row gap-4 {{ ! empty($item->unavailable) ? 'opacity-80' : '' }}">
                            @if($item->product)
                                <a href="{{ route('products.show', $item->product) }}" class="w-full sm:w-28 h-28 shrink-0 rounded-xl overflow-hidden border border-line flex items-center justify-center" style="background: var(--bg-2);">
                                    @if($item->product->images->isNotEmpty())
                                        <img src="{{ $item->product->image_url }}" alt="{{ $item->product->name }}" class="h-full w-full object-cover">
                                    @else
                                        <img src="{{ asset('images/logo-mark.svg') }}" alt="" class="w-12 h-12 opacity-80">
                                    @endif
                                </a>
                            @else
                                <div class="w-full sm:w-28 h-28 shrink-0 rounded-xl overflow-hidden border border-line flex items-center justify-center" style="background: var(--bg-2);">
                                    <img src="{{ asset('images/logo-mark.svg') }}" alt="" class="w-12 h-12 opacity-80">
                                </div>
                            @endif
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        @if($item->product)
                                            <a href="{{ route('products.show', $item->product) }}" class="font-bold hover:text-primary2" dir="auto">{{ $item->product->name }}</a>
                                        @else
                                            <span class="font-bold">محصول ناموجود</span>
                                        @endif
                                        @if(! empty($item->unavailable))
                                            <p class="text-xs text-danger mt-1">{{ $item->unavailable_reason ?? 'این محصول در حال حاضر قابل خرید نیست.' }}</p>
                                        @endif
                                        @if($item->plan)<p class="text-xs text-muted mt-1">طرح: {{ $item->plan->name }} ({{ $item->plan->price_type === 'subscription' ? config('nexora.billing_intervals.'.$item->plan->billing_interval.'.title', '') : $item->plan->price_type }})
                                            @if($item->plan->price_type === 'subscription') — تا {{ jalali(now()->addDays($item->plan->duration_days ?: 30)) }}@endif</p>@endif
                                        @if($item->variant)<p class="text-xs text-muted mt-1">تنوع: {{ $item->variant->name }}</p>@endif
                                    </div>
                                    <p class="font-extrabold text-primary2 whitespace-nowrap">{{ ! empty($item->unavailable) ? '—' : toman($item->line_total) }}</p>
                                </div>
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                    <form method="POST" action="{{ route('cart.update', $item->id) }}" class="flex items-center gap-2">
                                        @csrf @method('PATCH')
                                        <label for="qty_{{ $item->id }}" class="text-xs text-muted">تعداد:</label>
                                        <input id="qty_{{ $item->id }}" type="number" name="quantity" value="{{ $item->quantity }}" min="0" max="{{ ! empty($item->available_quantity) ? min(100, (int) $item->available_quantity) : 100 }}" class="input input-sm w-20" dir="ltr" aria-label="تعداد">
                                        <button class="btn btn-secondary btn-xs">به‌روزرسانی</button>
                                    </form>
                                    <form method="POST" action="{{ route('cart.remove', $item->id) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-ghost btn-xs text-danger"><x-icon name="trash" class="w-4 h-4" /> حذف</button>
                                    </form>
                                </div>
                                <p class="mt-2 text-xs text-muted">قیمت واحد: {{ toman($item->unit_price) }} @if($item->product && $item->product->price_type === 'free') (رایگان) @endif</p>
                            </div>
                        </div>
                    @endforeach
                    <div class="flex items-center justify-between pt-2">
                        <a href="{{ route('products.index') }}" class="btn btn-ghost btn-sm">→ ادامه خرید</a>
                    </div>
                </div>

                <aside class="card-glass p-6 space-y-5 lg:sticky lg:top-24">
                    <h2 class="font-extrabold text-lg">خلاصه سفارش</h2>
                    <div class="space-y-2.5 text-sm">
                        <div class="flex justify-between"><span class="text-muted">جمع اقلام ({{ fa_num($count) }} عدد)</span><span>{{ toman($subtotal) }}</span></div>
                        @if($discount_total > 0)
                            <div class="flex justify-between text-success"><span>تخفیف ({{ $discount->code }})</span><span>− {{ toman($discount_total) }}</span></div>
                        @endif
                        <div class="flex justify-between"><span class="text-muted">هزینه ارسال</span><span class="text-xs text-muted">در صورت وجود، بعداً اعلام می‌شود</span></div>
                        <div class="divider"></div>
                        <div class="flex justify-between text-base font-extrabold"><span>مبلغ قابل پرداخت</span><span class="text-primary2">{{ toman($total) }}</span></div>
                    </div>

                    <form method="POST" action="{{ route('cart.discount') }}" class="space-y-2">
                        @csrf
                        @if($discount)
                            <div class="flex items-center justify-between rounded-xl border border-line px-3 py-2 text-sm">
                                <span class="badge badge-success">{{ $discount->code }} فعال است</span>
                                <button form="remove-discount-form" class="text-xs text-danger hover:underline">حذف کد</button>
                            </div>
                            <form id="remove-discount-form" method="POST" action="{{ route('cart.discount.remove') }}">@csrf @method('DELETE')</form>
                        @else
                            <div class="flex gap-2">
                                <input name="code" placeholder="کد تخفیف" class="input input-sm" aria-label="کد تخفیف" dir="ltr">
                                <button class="btn btn-secondary btn-sm shrink-0">اعمال</button>
                            </div>
                        @endif
                    </form>

                    @auth
                        <a href="{{ route('checkout.index') }}" class="btn btn-primary w-full">ادامه و ثبت سفارش <x-icon name="arrow-left" class="w-4 h-4" /></a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary w-full">ورود برای تکمیل سفارش</a>
                        <p class="text-xs text-muted text-center">حساب ندارید؟ <a href="{{ route('register') }}" class="text-primary2 underline">ثبت‌نام کنید</a></p>
                    @endauth
                    <div class="alert alert-info text-xs leading-6">پرداخت آنلاین فعلاً فعال نیست. سفارش شما به‌صورت درخواست خرید ثبت می‌شود و برای هماهنگی پرداخت با شما تماس می‌گیریم.</div>
                </aside>
            </div>
        @endif
    </section>
@endsection
