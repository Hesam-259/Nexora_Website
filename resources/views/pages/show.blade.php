@extends('layouts.public')

@section('content')
    @if($page->sections->where('is_visible', true)->isNotEmpty())
        @include('partials.render-sections', ['sections' => $page->sections])
        @if($page->content)
            <section class="pb-14">
                <div class="container-x max-w-4xl prose-fa">{!! $page->content !!}</div>
            </section>
        @endif
    @else
        <section class="relative overflow-hidden py-14 sm:py-20 border-b border-line">
            <div class="aurora opacity-60"></div>
            <div class="container-x relative z-10">
                <nav class="text-xs text-muted mb-4" aria-label="مسیر صفحه">
                    <a href="{{ route('home') }}" class="hover:text-text">خانه</a>
                    <span class="mx-1.5">/</span>
                    <span>{{ $page->title }}</span>
                </nav>
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">{{ $page->title }}</h1>
                @if($page->excerpt)<p class="section-sub">{{ $page->excerpt }}</p>@endif
            </div>
        </section>
        <section class="py-10 sm:py-14">
            <div class="container-x {{ $page->template === 'legal' ? 'max-w-4xl' : '' }}">
                <div class="prose-fa">{!! $page->content !!}</div>
            </div>
        </section>
    @endif
@endsection
