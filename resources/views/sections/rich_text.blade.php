@php $c = $content + ['title' => '', 'body' => '']; @endphp
<section class="py-12 sm:py-16">
    <div class="container-x max-w-4xl">
        @if($c['title'])<h2 class="section-title mb-6 reveal">{{ $c['title'] }}</h2>@endif
        <div class="prose-fa reveal">{!! $c['body'] !!}</div>
    </div>
</section>
