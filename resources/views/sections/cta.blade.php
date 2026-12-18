@php
    $c = $content + ['title' => '', 'description' => '', 'primary_label' => '', 'primary_url' => '', 'secondary_label' => '', 'secondary_url' => ''];
    $href = fn ($url) => $url ? (str_starts_with($url, 'http') || str_starts_with($url, '/') ? $url : url($url)) : '#';
@endphp
<section class="py-14 sm:py-20">
    <div class="container-x">
        <div class="relative overflow-hidden rounded-3xl border border-line p-8 sm:p-12 text-center reveal" style="background: linear-gradient(135deg, color-mix(in srgb, var(--primary) 26%, var(--bg-2)), var(--bg-2) 55%, color-mix(in srgb, var(--accent) 18%, var(--bg-2)));">
            <div class="absolute inset-0 grid-overlay opacity-30 pointer-events-none"></div>
            <div class="relative">
                <h2 class="text-2xl sm:text-4xl font-extrabold tracking-tight">{{ $c['title'] }}</h2>
                @if($c['description'])<p class="mt-4 max-w-2xl mx-auto text-sm sm:text-base text-muted leading-8">{{ $c['description'] }}</p>@endif
                @if($c['primary_label'] || $c['secondary_label'])
                    <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                        @if($c['primary_label'])<a href="{{ $href($c['primary_url']) }}" class="btn btn-primary btn-lg">{{ $c['primary_label'] }} <x-icon name="arrow-left" class="w-5 h-5" /></a>@endif
                        @if($c['secondary_label'])<a href="{{ $href($c['secondary_url']) }}" class="btn btn-secondary btn-lg">{{ $c['secondary_label'] }}</a>@endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
