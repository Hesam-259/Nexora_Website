@extends('layouts.public')

@section('content')
    <article class="py-10 sm:py-14">
        <div class="container-x max-w-3xl">
            <nav class="text-xs text-muted mb-5" aria-label="مسیر صفحه">
                <a href="{{ route('home') }}" class="hover:text-text">خانه</a><span class="mx-1.5">/</span>
                <a href="{{ route('support.index') }}" class="hover:text-text">مرکز پشتیبانی</a>
                @if($article->category)<span class="mx-1.5">/</span><a href="{{ route('support.index') }}" class="hover:text-text">{{ $article->category->name }}</a>@endif
            </nav>
            <h1 class="text-3xl sm:text-4xl font-extrabold leading-[1.4] tracking-tight">{{ $article->title }}</h1>
            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted">
                <span class="inline-flex items-center gap-1.5"><x-icon name="eye" class="w-4 h-4" /> {{ fa_num($article->views) }} بازدید</span>
                @if($article->product)<a href="{{ route('products.show', $article->product) }}" class="hover:text-text inline-flex items-center gap-1.5"><x-icon name="box" class="w-4 h-4" /> {{ $article->product->name }}</a>@endif
            </div>
            @if($article->excerpt)<p class="mt-5 text-base text-muted leading-8 border-s-2 border-primary ps-4">{{ $article->excerpt }}</p>@endif
            <div class="card p-6 sm:p-8 mt-7">
                <div class="prose-fa">{!! $article->content !!}</div>
            </div>

            <div class="card-glass p-6 mt-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="font-bold">مشکل حل نشد؟</p>
                    <p class="text-sm text-muted mt-1">تیکت پشتیبانی ثبت کنید تا کارشناسان ما بررسی کنند.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('dashboard.tickets.create') }}" class="btn btn-primary btn-sm">ثبت تیکت</a>
                    <a href="{{ route('feedback.create') }}" class="btn btn-secondary btn-sm">ثبت بازخورد</a>
                </div>
            </div>

            @if($related->isNotEmpty())
                <div class="mt-10">
                    <h2 class="font-extrabold text-lg mb-4">مقالات مرتبط</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach($related as $item)
                            <a href="{{ route('support.article', $item) }}" class="card card-hover p-4 block text-sm font-medium">{{ $item->title }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </article>
@endsection
