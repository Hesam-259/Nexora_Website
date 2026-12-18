@php $c = $content + ['title' => '', 'items' => []]; @endphp
@if(! empty($c['items']))
<section class="py-14 sm:py-20">
    <div class="container-x">
        @if($c['title'])<h2 class="section-title text-center mb-10 reveal">{{ $c['title'] }}</h2>@endif
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($c['items'] as $item)
                <div class="card-glass p-6 text-center reveal">
                    <p class="text-3xl font-extrabold bg-clip-text text-transparent" style="background-image: linear-gradient(120deg, var(--primary-2), var(--accent));">{{ $item['a'] ?? '' }}</p>
                    <p class="mt-2 text-sm text-muted">{{ $item['b'] ?? '' }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
