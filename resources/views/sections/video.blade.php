@php
    $c = $content + ['title' => '', 'description' => '', 'video_url' => ''];
    $embed = '';
    if ($c['video_url'] && preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|aparat\.com/v/)([A-Za-z0-9_-]+)~', $c['video_url'], $m)) {
        $embed = str_contains($c['video_url'], 'aparat') ? 'https://www.aparat.com/video/video/embed/videohash/'.$m[1].'/vt/frame' : 'https://www.youtube.com/embed/'.$m[1];
    }
@endphp
@if($c['video_url'])
<section class="py-14 sm:py-20">
    <div class="container-x max-w-4xl">
        @if($c['title'])<h2 class="section-title text-center reveal">{{ $c['title'] }}</h2>@endif
        @if($c['description'])<p class="section-sub mx-auto text-center mb-8 reveal">{{ $c['description'] }}</p>@endif
        <div class="card overflow-hidden aspect-video reveal">
            @if($embed)
                <iframe src="{{ $embed }}" class="h-full w-full" title="{{ $c['title'] ?: 'ویدیو' }}" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
            @elseif(str_starts_with($c['video_url'], 'https://') && preg_match('/\.(mp4|webm|ogg)(\?.*)?$/i', $c['video_url']))
                <video src="{{ $c['video_url'] }}" controls preload="metadata" class="h-full w-full"></video>
            @else
                <div class="empty-state h-full"><a href="{{ $c['video_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">مشاهده ویدیو <x-icon name="external" class="w-4 h-4" /></a></div>
            @endif
        </div>
    </div>
</section>
@endif
