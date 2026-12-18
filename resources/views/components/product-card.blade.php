@props(['product'])
@php
    $product->loadMissing(['images', 'category']);
@endphp
<article class="card card-hover overflow-hidden flex flex-col group reveal">
    <a href="{{ route('products.show', $product) }}" class="block relative overflow-hidden aspect-[16/10]" style="background: linear-gradient(135deg, color-mix(in srgb, var(--primary) 22%, var(--bg-2)), var(--bg-2) 60%, color-mix(in srgb, var(--accent) 16%, var(--bg-2)));">
        @if($product->images->isNotEmpty())
            <img src="{{ $product->image_url }}" alt="{{ $product->images->first()->alt ?: $product->name }}" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
        @else
            <div class="flex h-full w-full items-center justify-center">
                <span class="text-3xl font-extrabold opacity-80" dir="ltr">{{ \Illuminate\Support\Str::of($product->name)->after('Nexora ')->limit(10, '') ?: 'NXR' }}</span>
            </div>
        @endif
        <div class="absolute top-3 inset-inline-start-3 flex gap-1.5" style="inset-inline-start: 0.75rem;">
            @if($product->is_featured)<span class="badge badge-primary backdrop-blur">ویژه</span>@endif
            @if($product->price_type === 'free')<span class="badge badge-success backdrop-blur">رایگان</span>@endif
        </div>
    </a>
    <div class="flex flex-1 flex-col p-5">
        <div class="flex items-center justify-between gap-2 text-xs text-muted">
            <span>{{ $product->category?->name ?? $product->type_label }}</span>
            <span class="badge badge-muted">{{ $product->type_label }}</span>
        </div>
        <h3 class="mt-3 text-lg font-bold">
            <a href="{{ route('products.show', $product) }}" class="hover:text-primary2 transition-colors" dir="auto">{{ $product->name }}</a>
        </h3>
        @if($product->tagline)
            <p class="mt-1.5 text-sm text-muted leading-6 line-clamp-2" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">{{ $product->tagline }}</p>
        @elseif($product->short_description)
            <p class="mt-1.5 text-sm text-muted leading-6 line-clamp-2">{{ \Illuminate\Support\Str::limit($product->short_description, 110) }}</p>
        @endif
        <div class="mt-auto pt-5 flex items-center justify-between gap-2">
            <div>
                <p class="text-xs text-muted">قیمت</p>
                <p class="font-extrabold text-primary2">{{ $product->price_label }}</p>
            </div>
            <a href="{{ route('products.show', $product) }}" class="btn btn-secondary btn-sm">مشاهده <x-icon name="arrow-left" class="w-4 h-4" /></a>
        </div>
    </div>
</article>
