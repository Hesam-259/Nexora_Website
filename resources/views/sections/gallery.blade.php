@php $c = $content + ['title' => '', 'items' => []]; @endphp
@if(! empty($c['items']))
<section class="py-14 sm:py-20">
    <div class="container-x">
        @if($c['title'])<h2 class="section-title mb-8 reveal">{{ $c['title'] }}</h2>@endif
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($c['items'] as $item)
                @php $src = $item['a'] ?? ''; @endphp
                @if($src)
                    <figure class="card card-hover overflow-hidden reveal">
                        <img src="{{ str_starts_with($src, 'http') || str_starts_with($src, '/') ? $src : asset('storage/'.$src) }}" alt="{{ $item['b'] ?? '' }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
                        @if(! empty($item['b']))<figcaption class="p-4 text-sm text-muted">{{ $item['b'] }}</figcaption>@endif
                    </figure>
                @endif
            @endforeach
        </div>
    </div>
</section>
@endif
