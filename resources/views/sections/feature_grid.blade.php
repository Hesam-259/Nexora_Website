@php $c = $content + ['title' => '', 'subtitle' => '', 'items' => []]; @endphp
<section class="py-14 sm:py-20">
    <div class="container-x">
        @if($c['title'] || $c['subtitle'])
            <div class="text-center mb-10 reveal">
                @if($c['title'])<h2 class="section-title">{{ $c['title'] }}</h2>@endif
                @if($c['subtitle'])<p class="section-sub mx-auto">{{ $c['subtitle'] }}</p>@endif
            </div>
        @endif
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($c['items'] as $i => $item)
                <div class="card card-hover p-6 reveal">
                    <div class="mb-4 inline-flex h-11 w-11 items-center justify-center rounded-xl text-primary2" style="background: color-mix(in srgb, var(--primary) 14%, transparent);">
                        <x-icon name="{{ ['sparkle','shield','globe','cpu','layers','chart','wrench','box'][$i % 8] }}" class="w-5 h-5" />
                    </div>
                    <h3 class="font-bold text-base">{{ is_array($item) ? ($item['a'] ?? '') : $item }}</h3>
                    @if(is_array($item) && ! empty($item['b']))
                        <p class="mt-2 text-sm text-muted leading-7">{{ $item['b'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
