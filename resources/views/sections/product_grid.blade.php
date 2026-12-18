@php
    $c = $content + ['title' => 'محصولات ما', 'subtitle' => '', 'featured_only' => false, 'category_slug' => '', 'limit' => 6, 'view_all_label' => '', 'view_all_url' => ''];
    $query = \App\Models\Product::published()->with(['images', 'category']);
    if ($c['featured_only']) { $query->featured(); }
    if ($c['category_slug']) {
        $query->whereHas('category', fn ($q) => $q->where('slug', $c['category_slug']));
    }
    $limit = max(1, min(12, (int) $c['limit'] ?: 6));
    $products = $query->orderByDesc('is_featured')->orderBy('sort_order')->limit($limit)->get();
    $href = fn ($url) => $url ? (str_starts_with($url, 'http') || str_starts_with($url, '/') ? $url : url($url)) : '#';
@endphp
<section class="py-14 sm:py-20">
    <div class="container-x">
        <div class="flex flex-wrap items-end justify-between gap-4 mb-8 reveal">
            <div>
                <h2 class="section-title">{{ $c['title'] }}</h2>
                @if($c['subtitle'])<p class="section-sub">{{ $c['subtitle'] }}</p>@endif
            </div>
            @if($c['view_all_label'])
                <a href="{{ $href($c['view_all_url'] ?: route('products.index')) }}" class="btn btn-secondary btn-sm">{{ $c['view_all_label'] }} <x-icon name="arrow-left" class="w-4 h-4" /></a>
            @endif
        </div>
        @if($products->isEmpty())
            <div class="card empty-state"><p>هنوز محصولی برای نمایش وجود ندارد.</p></div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        @endif
    </div>
</section>
