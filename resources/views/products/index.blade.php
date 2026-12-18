@extends('layouts.public')

@section('content')
    <section class="relative overflow-hidden py-12 sm:py-16 border-b border-line">
        <div class="aurora opacity-60"></div>
        <div class="container-x relative z-10">
            <nav class="text-xs text-muted mb-4" aria-label="مسیر صفحه">
                <a href="{{ route('home') }}" class="hover:text-text">خانه</a><span class="mx-1.5">/</span>
                @isset($currentCategory)<a href="{{ route('products.index') }}" class="hover:text-text">محصولات</a><span class="mx-1.5">/</span><span>{{ $currentCategory->name }}</span>@else<span>محصولات</span>@endisset
            </nav>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">{{ isset($currentCategory) ? $currentCategory->name : 'محصولات Nexora' }}</h1>
            <p class="section-sub">{{ isset($currentCategory) ? ($currentCategory->description ?: 'محصولات دسته '.$currentCategory->name) : 'نرم‌افزارها، ابزارهای هوش مصنوعی و راهکارهایی که برای کار واقعی ساخته شده‌اند.' }}</p>
        </div>
    </section>

    <section class="py-10 sm:py-14">
        <div class="container-x grid gap-6 lg:grid-cols-[240px_1fr] items-start">
            <aside class="card p-5 lg:sticky lg:top-24 space-y-6">
                <div>
                    <h2 class="text-sm font-bold mb-3">دسته‌بندی‌ها</h2>
                    <div class="space-y-1">
                        <a href="{{ route('products.index') }}" class="sidebar-link {{ ! request('category') ? 'is-active' : '' }}">همه محصولات</a>
                        @foreach($categories as $cat)
                            <a href="{{ route('products.category', $cat) }}" class="sidebar-link {{ request('category') === $cat->slug ? 'is-active' : '' }}">
                                <span class="flex-1">{{ $cat->name }}</span>
                                <span class="text-xs opacity-70">{{ fa_num($cat->products_count) }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
                <div class="divider"></div>
                <form method="GET" action="{{ route('products.index') }}" class="space-y-4">
                    @if(request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
                    <div>
                        <label for="p_q" class="label text-xs mb-1.5">جستجو</label>
                        <input id="p_q" type="search" name="q" value="{{ request('q') }}" placeholder="نام محصول..." class="input input-sm">
                    </div>
                    <div>
                        <label for="p_type" class="label text-xs mb-1.5">نوع محصول</label>
                        <select id="p_type" name="type" class="input input-sm">
                            <option value="">همه انواع</option>
                            @foreach(config('nexora.product_types') as $key => $label)
                                <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="p_pricing" class="label text-xs mb-1.5">قیمت</label>
                        <select id="p_pricing" name="pricing" class="input input-sm">
                            <option value="">همه</option>
                            <option value="free" @selected(request('pricing') === 'free')>رایگان</option>
                            <option value="paid" @selected(request('pricing') === 'paid')>دارای قیمت مشخص</option>
                        </select>
                    </div>
                    <div>
                        <label for="p_sort" class="label text-xs mb-1.5">مرتب‌سازی</label>
                        <select id="p_sort" name="sort" class="input input-sm">
                            <option value="featured" @selected(request('sort', 'featured') === 'featured')>پیشنهادی</option>
                            <option value="newest" @selected(request('sort') === 'newest')>جدیدترین</option>
                            <option value="cheapest" @selected(request('sort') === 'cheapest')>ارزان‌ترین</option>
                            <option value="expensive" @selected(request('sort') === 'expensive')>گران‌ترین</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button class="btn btn-primary btn-sm flex-1">اعمال فیلتر</button>
                        <a href="{{ route('products.index') }}" class="btn btn-ghost btn-sm">پاک کردن</a>
                    </div>
                </form>
            </aside>

            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-5 text-sm text-muted">
                    <span>{{ fa_num($products->total()) }} محصول یافت شد</span>
                    @if(request('q'))<span>جستجو برای: «{{ request('q') }}»</span>@endif
                </div>
                @if($products->isEmpty())
                    <div class="card empty-state">
                        <p class="font-medium text-text">محصولی با این فیلترها پیدا نشد.</p>
                        <p class="text-sm mt-1">فیلترها را تغییر دهید یا همه محصولات را ببینید.</p>
                        <a href="{{ route('products.index') }}" class="btn btn-secondary btn-sm mt-4">مشاهده همه محصولات</a>
                    </div>
                @else
                    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach($products as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </div>
                    <div class="mt-8">{{ $products->links() }}</div>
                @endif
            </div>
        </div>
    </section>
@endsection
