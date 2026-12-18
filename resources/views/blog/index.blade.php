@extends('layouts.public')

@section('content')
    <section class="relative overflow-hidden py-12 sm:py-16 border-b border-line">
        <div class="aurora opacity-60"></div>
        <div class="container-x relative z-10">
            <nav class="text-xs text-muted mb-4"><a href="{{ route('home') }}" class="hover:text-text">خانه</a><span class="mx-1.5">/</span><a href="{{ route('blog.index') }}" class="hover:text-text">وبلاگ</a>@isset($currentCategory)<span class="mx-1.5">/</span><span>{{ $currentCategory->name }}</span>@endisset</nav>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">{{ $title ?? 'مجله Nexora' }}</h1>
            <p class="section-sub">{{ $metaDescription ?? '' }}</p>
            <form method="GET" action="{{ route('blog.index') }}" class="mt-6 max-w-lg flex gap-2">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="جستجو در مقاله‌ها..." class="input" aria-label="جستجو">
                <button class="btn btn-primary btn-sm shrink-0">جستجو</button>
            </form>
        </div>
    </section>

    <section class="py-10 sm:py-14">
        <div class="container-x">
            @if($categories->isNotEmpty())
                <div class="flex flex-wrap gap-2 mb-8">
                    <a href="{{ route('blog.index') }}" class="btn btn-sm {{ ! isset($currentCategory) ? 'btn-primary' : 'btn-secondary' }}">همه</a>
                    @foreach($categories as $cat)
                        <a href="{{ route('blog.category', $cat) }}" class="btn btn-sm {{ (isset($currentCategory) && $currentCategory->id === $cat->id) ? 'btn-primary' : 'btn-secondary' }}">{{ $cat->name }} <span class="opacity-70">{{ fa_num($cat->posts_count) }}</span></a>
                    @endforeach
                </div>
            @endif

            @if($posts->isEmpty())
                <div class="card empty-state"><p class="font-medium text-text">مقاله‌ای یافت نشد.</p><a href="{{ route('blog.index') }}" class="btn btn-secondary btn-sm mt-4">همه مقاله‌ها</a></div>
            @else
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($posts as $post)
                        <article class="card card-hover overflow-hidden flex flex-col reveal">
                            <a href="{{ route('blog.show', $post) }}" class="block aspect-[16/9] overflow-hidden" style="background: linear-gradient(135deg, color-mix(in srgb, var(--primary) 20%, var(--bg-2)), var(--bg-2) 60%, color-mix(in srgb, var(--accent) 14%, var(--bg-2)));">
                                @if($post->cover_image)
                                    <img src="{{ str_starts_with($post->cover_image, 'http') ? $post->cover_image : asset('storage/'.$post->cover_image) }}" alt="{{ $post->title }}" loading="lazy" class="h-full w-full object-cover">
                                @else
                                    <div class="flex h-full w-full items-center justify-center"><x-icon name="book" class="w-12 h-12 opacity-50" /></div>
                                @endif
                            </a>
                            <div class="p-5 flex flex-col flex-1">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                                    @if($post->category)<span class="badge badge-primary">{{ $post->category->name }}</span>@endif
                                    <span>{{ jalali($post->published_at ?? $post->created_at) }}</span>
                                </div>
                                <h2 class="mt-3 text-lg font-bold leading-8"><a href="{{ route('blog.show', $post) }}" class="hover:text-primary2 transition-colors">{{ $post->title }}</a></h2>
                                @if($post->excerpt)<p class="mt-2 text-sm text-muted leading-7">{{ \Illuminate\Support\Str::limit($post->excerpt, 130) }}</p>@endif
                                <div class="mt-auto pt-4"><a href="{{ route('blog.show', $post) }}" class="text-sm font-bold text-primary2 inline-flex items-center gap-1">ادامه مطلب <x-icon name="arrow-left" class="w-4 h-4" /></a></div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="mt-8">{{ $posts->links() }}</div>
            @endif
        </div>
    </section>
@endsection
