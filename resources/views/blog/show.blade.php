@extends('layouts.public')

@push('head')
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">
{
    "@@context": "https://schema.org",
    "@type": "BlogPosting",
    "headline": @json($post->title),
    "description": @json(\Illuminate\Support\Str::limit((string) ($post->excerpt ?: strip_tags($post->content)), 250)),
    "datePublished": @json(($post->published_at ?? $post->created_at)->toIso8601String()),
    "dateModified": @json($post->updated_at->toIso8601String()),
    "author": {"@type": "Organization", "name": "Nexora"},
    "publisher": {"@type": "Organization", "name": "Nexora", "logo": {"@type": "ImageObject", "url": "{{ asset('images/logo-full.svg') }}"}},
    "mainEntityOfPage": @json(route('blog.show', $post))
}
</script>
@endpush

@section('content')
    <article class="py-10 sm:py-14">
        <div class="container-x max-w-3xl">
            <nav class="text-xs text-muted mb-5"><a href="{{ route('home') }}" class="hover:text-text">خانه</a><span class="mx-1.5">/</span><a href="{{ route('blog.index') }}" class="hover:text-text">وبلاگ</a>@if($post->category)<span class="mx-1.5">/</span><a href="{{ route('blog.category', $post->category) }}" class="hover:text-text">{{ $post->category->name }}</a>@endif</nav>
            <h1 class="text-3xl sm:text-4xl font-extrabold leading-[1.4] tracking-tight">{{ $post->title }}</h1>
            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-muted">
                <span class="inline-flex items-center gap-1.5"><x-icon name="clock" class="w-4 h-4" /> {{ jalali($post->published_at ?? $post->created_at) }}</span>
                @if($post->author)<span class="inline-flex items-center gap-1.5"><x-icon name="user" class="w-4 h-4" /> {{ $post->author->name }}</span>@endif
                <span class="inline-flex items-center gap-1.5"><x-icon name="eye" class="w-4 h-4" /> {{ fa_num($post->views) }} بازدید</span>
            </div>
            @if($post->cover_image)
                <img src="{{ str_starts_with($post->cover_image, 'http') ? $post->cover_image : asset('storage/'.$post->cover_image) }}" alt="{{ $post->title }}" class="mt-6 w-full rounded-3xl border border-line object-cover">
            @endif
            @if($post->excerpt)<p class="mt-6 text-base sm:text-lg text-muted leading-8 border-s-2 border-primary ps-4">{{ $post->excerpt }}</p>@endif
            <div class="prose-fa mt-8">{!! $post->content !!}</div>

            @if($post->tags->isNotEmpty())
                <div class="mt-8 flex flex-wrap items-center gap-2">
                    <span class="text-xs text-muted">برچسب‌ها:</span>
                    @foreach($post->tags as $tag)
                        <a href="{{ route('blog.tag', $tag) }}" class="badge badge-muted hover:text-text">#{{ $tag->name }}</a>
                    @endforeach
                </div>
            @endif

            <div class="mt-10 card-glass p-6">
                <h2 class="font-bold mb-2">نظر یا سوالی درباره این مقاله دارید؟</h2>
                <p class="text-sm text-muted mb-4">از طریق فرم بازخورد یا پشتیبانی با ما در ارتباط باشید.</p>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('feedback.create') }}" class="btn btn-primary btn-sm">ثبت بازخورد</a>
                    <a href="{{ route('support.index') }}" class="btn btn-secondary btn-sm">مرکز پشتیبانی</a>
                </div>
            </div>
        </div>
    </article>

    @if($related->isNotEmpty())
        <section class="py-10 border-t border-line">
            <div class="container-x max-w-5xl">
                <h2 class="text-xl font-extrabold mb-6">مقاله‌های مرتبط</h2>
                <div class="grid gap-5 sm:grid-cols-3">
                    @foreach($related as $item)
                        <a href="{{ route('blog.show', $item) }}" class="card card-hover p-5 block">
                            <p class="text-xs text-muted">{{ jalali($item->published_at ?? $item->created_at) }}</p>
                            <h3 class="mt-2 font-bold leading-7">{{ $item->title }}</h3>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
