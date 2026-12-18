@php
    $c = $content + ['title' => '', 'body' => '', 'image' => '', 'image_side' => 'start', 'bullets' => [], 'cta_label' => '', 'cta_url' => ''];
    $href = fn ($url) => $url ? (str_starts_with($url, 'http') || str_starts_with($url, '/') ? $url : url($url)) : '#';
@endphp
<section class="py-14 sm:py-20">
    <div class="container-x">
        <div class="grid items-center gap-10 lg:grid-cols-2">
            <div class="reveal {{ $c['image_side'] === 'end' ? 'lg:order-2' : '' }}">
                @if($c['title'])<h2 class="section-title">{{ $c['title'] }}</h2>@endif
                @if($c['body'])<div class="prose-fa mt-5">{!! $c['body'] !!}</div>@endif
                @if(! empty($c['bullets']))
                    <ul class="mt-6 space-y-3">
                        @foreach($c['bullets'] as $b)
                            <li class="flex items-start gap-2.5 text-sm"><span class="mt-1.5 inline-flex h-1.5 w-1.5 rounded-full shrink-0" style="background: var(--accent);"></span><span>{{ $b }}</span></li>
                        @endforeach
                    </ul>
                @endif
                @if($c['cta_label'])
                    <a href="{{ $href($c['cta_url']) }}" class="btn btn-primary mt-7">{{ $c['cta_label'] }} <x-icon name="arrow-left" class="w-4 h-4" /></a>
                @endif
            </div>
            <div class="reveal {{ $c['image_side'] === 'end' ? 'lg:order-1' : '' }}">
                @if($c['image'])
                    <img src="{{ str_starts_with($c['image'], 'http') ? $c['image'] : asset('storage/'.$c['image']) }}" alt="{{ $c['title'] }}" loading="lazy" class="w-full rounded-3xl border border-line object-cover">
                @else
                    <div class="card-glass p-8 aspect-[4/3] flex items-center justify-center relative overflow-hidden">
                        <div class="absolute inset-0" style="background: radial-gradient(circle at 30% 20%, var(--glow-1), transparent 55%), radial-gradient(circle at 80% 80%, var(--glow-2), transparent 50%);"></div>
                        <img src="{{ asset('images/logo-mark.svg') }}" alt="" class="relative w-28 h-28 rounded-3xl opacity-90 shadow-2xl">
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
