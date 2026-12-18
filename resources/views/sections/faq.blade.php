@php
    $c = $content + ['title' => 'پرسش‌های متداول', 'subtitle' => '', 'limit' => 6, 'view_all_label' => '', 'view_all_url' => ''];
    $faqs = \App\Models\Faq::published()->whereNull('product_id')->orderBy('sort_order')->limit(max(1, min(20, (int) $c['limit'] ?: 6)))->get();
    $href = fn ($url) => $url ? (str_starts_with($url, 'http') || str_starts_with($url, '/') ? $url : url($url)) : '#';
@endphp
@if($faqs->isNotEmpty())
<section class="py-14 sm:py-20">
    <div class="container-x max-w-4xl">
        <div class="text-center mb-8 reveal">
            <h2 class="section-title">{{ $c['title'] }}</h2>
            @if($c['subtitle'])<p class="section-sub mx-auto">{{ $c['subtitle'] }}</p>@endif
        </div>
        <x-faq-list :faqs="$faqs" class="reveal" />
        @if($c['view_all_label'])
            <div class="mt-7 text-center"><a href="{{ $href($c['view_all_url'] ?: route('faq')) }}" class="btn btn-secondary btn-sm">{{ $c['view_all_label'] }} <x-icon name="arrow-left" class="w-4 h-4" /></a></div>
        @endif
    </div>
</section>
@endif
