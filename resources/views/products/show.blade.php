@extends('layouts.public')

@push('head')
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">
{
    "@@context": "https://schema.org",
    "@type": "Product",
    "name": @json($product->name),
    "description": @json(\Illuminate\Support\Str::limit((string) ($product->short_description ?: $product->tagline), 300)),
    "sku": @json($product->sku),
    "brand": {"@type": "Brand", "name": "Nexora"},
    "image": @json($product->image_url),
    "url": @json(route('products.show', $product)),
    @if($product->price !== null && in_array($product->price_type, ['one_time', 'lifetime', 'subscription', 'free']))
    "offers": {
        "@type": "Offer",
        "priceCurrency": "IRR",
        "price": {{ (int) $product->price * 10 }},
        "availability": "{{ $product->in_stock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' }}",
        "url": @json(route('products.show', $product))
    },
    @endif
    "category": @json($product->category?->name)
}
</script>
@endpush

@section('content')
@php
    $plans = $product->plans;
    $defaultPlan = $plans->firstWhere('is_popular', true) ?? $plans->first();
    $purchasable = $product->is_purchasable && $product->price_type !== 'contact' && $product->price_type !== 'custom' && ($plans->isEmpty() || $plans->contains(fn ($p) => ! in_array($p->price_type, ['contact', 'custom'])));
@endphp
<section class="relative overflow-hidden pt-8 pb-12 border-b border-line">
    <div class="aurora opacity-50"></div>
    <div class="container-x relative z-10">
        <nav class="text-xs text-muted mb-5" aria-label="مسیر صفحه">
            <a href="{{ route('home') }}" class="hover:text-text">خانه</a><span class="mx-1.5">/</span>
            <a href="{{ route('products.index') }}" class="hover:text-text">محصولات</a><span class="mx-1.5">/</span>
            @if($product->category)<a href="{{ route('products.category', $product->category) }}" class="hover:text-text">{{ $product->category->name }}</a><span class="mx-1.5">/</span>@endif
            <span>{{ $product->name }}</span>
        </nav>

        <div class="grid gap-8 lg:grid-cols-[1.05fr_0.95fr] items-start" x-data="{ activeImage: 0 }">
            {{-- Gallery --}}
            <div>
                <div class="card-glass overflow-hidden aspect-[16/10] relative" style="background: linear-gradient(135deg, color-mix(in srgb, var(--primary) 20%, var(--bg-2)), var(--bg-2) 60%, color-mix(in srgb, var(--accent) 14%, var(--bg-2)));">
                    @if($product->images->isNotEmpty())
                        @foreach($product->images as $i => $img)
                            <img x-show="activeImage === {{ $i }}" src="{{ $img->url }}" alt="{{ $img->alt ?: $product->name }}" class="absolute inset-0 h-full w-full object-contain p-4" loading="{{ $i === 0 ? 'eager' : 'lazy' }}">
                        @endforeach
                    @else
                        <div class="absolute inset-0 flex flex-col items-center justify-center gap-4">
                            <img src="{{ asset('images/logo-mark.svg') }}" alt="" class="w-20 h-20 rounded-2xl shadow-2xl">
                            <span class="text-2xl font-extrabold" dir="ltr">{{ $product->name }}</span>
                            <span class="badge badge-muted">{{ $product->type_label }}</span>
                        </div>
                    @endif
                </div>
                @if($product->images->count() > 1)
                    <div class="mt-3 grid grid-cols-5 gap-2">
                        @foreach($product->images as $i => $img)
                            <button type="button" @click="activeImage = {{ $i }}" class="overflow-hidden rounded-xl border aspect-[16/10] transition" :class="activeImage === {{ $i }} ? 'border-primary' : 'border-line opacity-70 hover:opacity-100'" aria-label="تصویر {{ fa_num($i + 1) }}">
                                <img src="{{ $img->url }}" alt="" class="h-full w-full object-cover" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif

                {{-- Desktop features quick list --}}
                @if(! empty($product->features))
                    <div class="card p-6 mt-5 hidden lg:block">
                        <h2 class="font-bold mb-4">ویژگی‌های کلیدی</h2>
                        <ul class="grid gap-3 sm:grid-cols-2">
                            @foreach($product->features as $feature)
                                <li class="flex items-start gap-2.5 text-sm"><x-icon name="check-circle" class="w-4.5 h-4.5 shrink-0 mt-0.5 text-accent" /> <span>{{ $feature }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            {{-- Purchase panel --}}
            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge badge-primary">{{ $product->type_label }}</span>
                    @if($product->category)<span class="badge badge-muted">{{ $product->category->name }}</span>@endif
                    @if($product->is_featured)<span class="badge badge-info"><x-icon name="star" class="w-3 h-3" /> محصول ویژه</span>@endif
                    @if($product->sku)<span class="badge badge-muted" dir="ltr">SKU: {{ $product->sku }}</span>@endif
                </div>
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight" dir="auto">{{ $product->name }}</h1>
                @if($product->tagline)<p class="text-base sm:text-lg text-muted leading-8">{{ $product->tagline }}</p>@endif

                <div class="card-glass p-5 sm:p-6 space-y-5">
                    <div class="flex items-end justify-between gap-3">
                        <div>
                            <p class="text-xs text-muted">قیمت</p>
                            <p class="text-2xl font-extrabold text-primary2">{{ $product->price_label }}</p>
                            @if($product->compare_at_price && $product->price && $product->compare_at_price > $product->price)
                                <p class="text-xs text-muted line-through">{{ toman($product->compare_at_price) }}</p>
                            @endif
                        </div>
                        <span class="badge {{ $product->in_stock ? 'badge-success' : 'badge-danger' }}">{{ $product->in_stock ? ($product->track_stock ? 'موجود در انبار' : 'قابل تهیه') : 'ناموجود' }}</span>
                    </div>

                    @if($product->track_stock && $product->stock_quantity !== null && $product->stock_quantity <= $product->low_stock_threshold && $product->stock_quantity > 0)
                        <p class="text-xs text-warning">موجودی محدود: {{ fa_num($product->stock_quantity) }} عدد</p>
                    @endif

                    @if($purchasable)
                        <form method="POST" action="{{ route('cart.add', $product) }}" class="space-y-4" x-data="{ qty: 1 }">
                            @csrf
                            @if($plans->isNotEmpty())
                                <div>
                                    <p class="label mb-2">انتخاب طرح</p>
                                    <div class="space-y-2">
                                        @foreach($plans as $plan)
                                            <label class="flex items-center justify-between gap-3 rounded-xl border border-line p-3.5 cursor-pointer transition hover:border-primary/60 has-[:checked]:border-primary has-[:checked]:bg-surface2">
                                                <span class="flex items-center gap-2.5">
                                                    <input type="radio" name="plan_id" value="{{ $plan->id }}" class="checkbox" @checked($defaultPlan && $defaultPlan->id === $plan->id)>
                                                    <span>
                                                        <span class="block text-sm font-bold">{{ $plan->name }}</span>
                                                        @if($plan->is_popular)<span class="badge badge-primary mt-1">پیشنهاد ما</span>@endif
                                                    </span>
                                                </span>
                                                <span class="text-sm font-extrabold text-primary2 whitespace-nowrap">{{ $plan->price_label }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            @if($product->variants->isNotEmpty())
                                <div>
                                    <label for="variant_id" class="label mb-1.5">انتخاب نسخه / تنوع</label>
                                    <select id="variant_id" name="variant_id" class="input">
                                        @foreach($product->variants as $variant)
                                            <option value="{{ $variant->id }}" @disabled($variant->stock_quantity <= 0 && $product->track_stock)>{{ $variant->name }} @if($variant->sku)({{ $variant->sku }})@endif @if($product->track_stock && $variant->stock_quantity <= 0) — ناموجود @endif</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <div class="flex items-center gap-3">
                                <label for="quantity" class="label text-sm">تعداد</label>
                                <div class="flex items-center rounded-xl border border-line overflow-hidden">
                                    <button type="button" class="px-3 py-2 hover:bg-surface2" @click="qty = Math.max(1, qty - 1)" aria-label="کاهش">−</button>
                                    <input id="quantity" name="quantity" type="number" min="1" max="100" x-model.number="qty" class="w-14 bg-transparent text-center text-sm py-2 outline-none" dir="ltr">
                                    <button type="button" class="px-3 py-2 hover:bg-surface2" @click="qty = Math.min(100, qty + 1)" aria-label="افزایش">+</button>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-primary flex-1 min-w-40"><x-icon name="cart" class="w-5 h-5" /> افزودن به سبد خرید</button>
                                <a href="{{ route('cart.index') }}" class="btn btn-secondary">مشاهده سبد</a>
                            </div>
                            <div class="alert alert-info text-xs leading-6">
                                <strong>توجه:</strong> پرداخت آنلاین در حال حاضر فعال نیست. با ثبت سفارش، درخواست خرید شما ثبت می‌شود و کارشناسان ما برای هماهنگی پرداخت و تحویل تماس می‌گیرند.
                            </div>
                        </form>
                    @else
                        <div class="space-y-3">
                            <p class="text-sm text-muted leading-7">این محصول قیمت ثابت ندارد و بر اساس نیاز سازمان شما برآورد می‌شود. برای دریافت پیش‌فاکتور و مشاوره با ما در تماس باشید.</p>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('contact') }}" class="btn btn-primary">درخواست مشاوره و قیمت</a>
                                <a href="{{ route('service-requests.create') }}" class="btn btn-secondary">درخواست خدمات حضوری</a>
                            </div>
                        </div>
                    @endif

                    <div class="flex items-center justify-between gap-2 pt-4 border-t border-line">
                        @auth
                            <form method="POST" action="{{ route('dashboard.wishlist.toggle', $product) }}" class="flex-1">
                                @csrf
                                <button class="btn btn-ghost btn-sm w-full {{ $inWishlist ? 'text-danger' : '' }}">
                                    <x-icon name="heart" class="w-4 h-4" /> {{ $inWishlist ? 'حذف از علاقه‌مندی‌ها' : 'افزودن به علاقه‌مندی‌ها' }}
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-ghost btn-sm flex-1"><x-icon name="heart" class="w-4 h-4" /> افزودن به علاقه‌مندی‌ها</a>
                        @endauth
                        <a href="{{ route('service-requests.create') }}" class="btn btn-ghost btn-sm"><x-icon name="wrench" class="w-4 h-4" /> نصب حضوری</a>
                    </div>
                </div>

                @if($product->short_description)
                    <p class="text-sm leading-8 text-muted">{{ $product->short_description }}</p>
                @endif
                @if($product->warranty_months)
                    <p class="text-xs text-muted flex items-center gap-1.5"><x-icon name="shield" class="w-4 h-4" /> گارانتی: {{ fa_num($product->warranty_months) }} ماه</p>
                @endif
            </div>
        </div>
    </div>
</section>

<section class="py-12 sm:py-16">
    <div class="container-x grid gap-8 lg:grid-cols-[1fr_320px] items-start">
        <div class="space-y-8 min-w-0">
            @if($product->description)
                <div class="card p-6 sm:p-8">
                    <h2 class="text-xl font-extrabold mb-4">معرفی محصول</h2>
                    <div class="prose-fa">{!! $product->description !!}</div>
                </div>
            @endif

            @if(! empty($product->features))
                <div class="card p-6 sm:p-8 lg:hidden">
                    <h2 class="text-xl font-extrabold mb-4">ویژگی‌های کلیدی</h2>
                    <ul class="grid gap-3 sm:grid-cols-2">
                        @foreach($product->features as $feature)
                            <li class="flex items-start gap-2.5 text-sm"><x-icon name="check-circle" class="w-4.5 h-4.5 shrink-0 mt-0.5 text-accent" /> <span>{{ $feature }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($product->video_url)
                <div class="card p-6 sm:p-8">
                    <h2 class="text-xl font-extrabold mb-4">ویدیوی معرفی</h2>
                    <div class="aspect-video rounded-xl overflow-hidden border border-line">
                        @if(preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|aparat\.com/v/)([A-Za-z0-9_-]+)~', $product->video_url, $m))
                            <iframe class="h-full w-full" src="{{ str_contains($product->video_url, 'aparat') ? 'https://www.aparat.com/video/video/embed/videohash/'.$m[1].'/vt/frame' : 'https://www.youtube.com/embed/'.$m[1] }}" title="{{ $product->name }}" loading="lazy" allowfullscreen></iframe>
                        @else
                            <div class="empty-state h-full"><a href="{{ $product->video_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">مشاهده ویدیو <x-icon name="external" class="w-4 h-4" /></a></div>
                        @endif
                    </div>
                </div>
            @endif

            @if(! empty($product->specs))
                <div class="card p-6 sm:p-8">
                    <h2 class="text-xl font-extrabold mb-4">مشخصات فنی</h2>
                    <div class="overflow-hidden rounded-xl border border-line">
                        <table class="table">
                            <tbody>
                                @foreach($product->specs as $spec)
                                    <tr>
                                        <th class="w-1/3 text-start">{{ $spec['key'] ?? 'مشخصه' }}</th>
                                        <td>{{ $spec['value'] ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if(! empty($product->compatibility) || $product->requirements)
                <div class="card p-6 sm:p-8">
                    <h2 class="text-xl font-extrabold mb-4">سازگاری و پیش‌نیازها</h2>
                    @if(! empty($product->compatibility))
                        <ul class="space-y-2.5 mb-4">
                            @foreach($product->compatibility as $c)
                                <li class="flex items-start gap-2 text-sm"><x-icon name="check" class="w-4 h-4 text-success shrink-0 mt-1" /> <span>{{ $c }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                    @if($product->requirements)
                        <div class="callout text-sm leading-7"><strong>موردنیازها:</strong> {{ $product->requirements }}</div>
                    @endif
                    @if($product->type === 'software' || $product->type === 'digital')
                        <p class="text-xs text-muted mt-3">تجهیزات و پیش‌نیازهای نهایی به پیکربندی نصب انتخابی شما بستگی دارد.</p>
                    @endif
                </div>
            @endif

            @if($product->docs)
                <div class="card p-6 sm:p-8">
                    <h2 class="text-xl font-extrabold mb-4">مستندات و راهنما</h2>
                    <div class="prose-fa">{!! $product->docs !!}</div>
                </div>
            @endif

            @if($versions->isNotEmpty())
                <div class="card p-6 sm:p-8">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <h2 class="text-xl font-extrabold">نسخه‌ها و به‌روزرسانی‌ها</h2>
                        <a href="{{ route('dashboard.downloads') }}" class="btn btn-secondary btn-sm"><x-icon name="download" class="w-4 h-4" /> مرکز دانلود</a>
                    </div>
                    <div class="space-y-3">
                        @foreach($versions as $version)
                            <div class="rounded-xl border border-line p-4" style="background: var(--surface-2);">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-extrabold" dir="ltr">v{{ $version->version }}</span>
                                    <span class="badge {{ $version->channel === 'stable' ? 'badge-success' : 'badge-warning' }}">{{ $version->channel === 'stable' ? 'پایدار' : 'بتا' }}</span>
                                    @if($version->is_latest)<span class="badge badge-primary">آخرین نسخه</span>@endif
                                    @if($version->released_at)<span class="text-xs text-muted">{{ jalali($version->released_at) }}</span>@endif
                                </div>
                                @if($version->release_notes)<div class="prose-fa mt-3 text-sm text-muted">{!! $version->release_notes !!}</div>@endif
                                @if($version->system_requirements)<p class="mt-2 text-xs text-muted"><strong>مشخصات موردنیاز:</strong> {{ $version->system_requirements }}</p>@endif
                                <p class="mt-3 text-xs text-muted">برای دانلود، لایسنس فعال یا صفحه رایگان محصول لازم است. پس از ورود به <a href="{{ route('dashboard.downloads') }}" class="text-primary2 underline">مرکز دانلود</a> بروید.</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($faqs->isNotEmpty())
                <div class="card p-6 sm:p-8">
                    <h2 class="text-xl font-extrabold mb-4">پرسش‌های متداول این محصول</h2>
                    <x-faq-list :faqs="$faqs" />
                </div>
            @endif
        </div>

        <aside class="space-y-4 lg:sticky lg:top-24">
            <div class="card p-5">
                <h3 class="font-bold mb-3">نیاز به راهنمایی دارید؟</h3>
                <p class="text-sm text-muted leading-7 mb-4">کارشناسان ما آماده پاسخ‌گویی به سوالات شما درباره این محصول هستند.</p>
                <div class="space-y-2">
                    <a href="{{ route('service-requests.create') }}" class="btn btn-primary btn-sm w-full">ثبت درخواست خدمات حضوری</a>
                    <a href="{{ route('contact') }}" class="btn btn-secondary btn-sm w-full">تماس با ما</a>
                    <a href="{{ route('support.index') }}" class="btn btn-ghost btn-sm w-full">مرکز پشتیبانی</a>
                </div>
            </div>
            <div class="card p-5 text-sm">
                <h3 class="font-bold mb-3">اطلاعات سریع</h3>
                <ul class="space-y-2.5 text-muted">
                    <li class="flex justify-between gap-2"><span>نوع</span><span class="text-text">{{ $product->type_label }}</span></li>
                    <li class="flex justify-between gap-2"><span>مدل قیمت</span><span class="text-text">{{ $product->price_type_label }}</span></li>
                    @if($product->billing_interval)<li class="flex justify-between gap-2"><span>دوره</span><span class="text-text">{{ config('nexora.billing_intervals.'.$product->billing_interval.'.title') }}</span></li>@endif
                    @if($product->barcode)<li class="flex justify-between gap-2"><span>بارکد</span><span class="text-text" dir="ltr">{{ $product->barcode }}</span></li>@endif
                    <li class="flex justify-between gap-2"><span>ارسال فیزیکی</span><span class="text-text">{{ $product->requires_shipping ? 'دارد' : 'ندارد (دیجیتال)' }}</span></li>
                </ul>
            </div>
        </aside>
    </div>
</section>

@if($related->isNotEmpty())
    <section class="py-10 border-t border-line">
        <div class="container-x">
            <h2 class="section-title mb-7">محصولات مرتبط</h2>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($related as $item)
                    <x-product-card :product="$item" />
                @endforeach
            </div>
        </div>
    </section>
@endif
@endsection
