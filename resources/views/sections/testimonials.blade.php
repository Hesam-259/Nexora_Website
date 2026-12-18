@php
    $c = $content + ['title' => 'نظرات مشتریان', 'subtitle' => ''];
    $testimonials = \App\Models\Testimonial::where('is_published', true)->orderBy('sort_order')->limit(6)->get();
@endphp
@if($testimonials->isNotEmpty())
<section class="py-14 sm:py-20">
    <div class="container-x">
        <div class="text-center mb-10 reveal">
            <h2 class="section-title">{{ $c['title'] }}</h2>
            @if($c['subtitle'])<p class="section-sub mx-auto">{{ $c['subtitle'] }}</p>@endif
        </div>
        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach($testimonials as $t)
                <figure class="card p-6 reveal">
                    @if($t->rating)
                        <div class="flex gap-0.5 text-warning mb-3" aria-label="{{ fa_num($t->rating) }} از ۵">
                            @for($i = 0; $i < $t->rating; $i++)<x-icon name="star" class="w-4 h-4" />@endfor
                        </div>
                    @endif
                    <blockquote class="text-sm leading-8 text-muted">«{{ $t->content }}»</blockquote>
                    <figcaption class="mt-4 flex items-center gap-3">
                        <img src="{{ $t->avatar ? (str_starts_with($t->avatar, 'http') ? $t->avatar : asset('storage/'.$t->avatar)) : asset('images/avatar-placeholder.svg') }}" alt="" class="h-10 w-10 rounded-full object-cover border border-line">
                        <div>
                            <p class="text-sm font-bold">{{ $t->name }}</p>
                            <p class="text-xs text-muted">{{ trim(($t->role ?? '').' — '.($t->company ?? ''), ' —') }}</p>
                        </div>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
@endif
