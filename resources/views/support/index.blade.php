@extends('layouts.public')

@section('content')
    <section class="relative overflow-hidden py-14 sm:py-16 border-b border-line">
        <div class="aurora opacity-60"></div>
        <div class="container-x relative z-10 max-w-4xl text-center">
            <span class="eyebrow">پشتیبانی Nexora</span>
            <h1 class="mt-5 text-3xl sm:text-5xl font-extrabold tracking-tight">مرکز پشتیبانی <span class="bg-clip-text text-transparent" style="background-image: linear-gradient(120deg, var(--primary-2), var(--accent));">Nexora</span></h1>
            <p class="section-sub mx-auto">راهنمای نصب، پرسش‌های متداول و پاسخ مشکلات رایج — یا تیکت بفرستید تا کارشناسان ما کمک کنند.</p>
            <form method="GET" action="{{ route('support.index') }}" class="mt-7 max-w-xl mx-auto flex gap-2">
                <input type="search" name="q" value="{{ $q }}" placeholder="مشکل یا موضوع خود را جستجو کنید..." class="input" aria-label="جستجو در پایگاه دانش">
                <button class="btn btn-primary shrink-0">جستجو</button>
            </form>
            <div class="mt-6 flex flex-wrap justify-center gap-2">
                <a href="{{ route('dashboard.tickets.create') }}" class="btn btn-primary btn-sm"><x-icon name="ticket" class="w-4 h-4" /> ثبت تیکت پشتیبانی</a>
                <a href="{{ route('faq') }}" class="btn btn-secondary btn-sm">پرسش‌های متداول</a>
                <a href="{{ route('feedback.create') }}" class="btn btn-ghost btn-sm">ثبت بازخورد</a>
            </div>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="container-x">
            @if($q !== '')
                <h2 class="text-xl font-extrabold mb-5">نتایج جستجو برای «{{ $q }}»</h2>
                @if($results->isEmpty())
                    <div class="card empty-state">
                        <p class="font-medium text-text">مقاله‌ای پیدا نشد.</p>
                        <p class="text-sm mt-1">عبارت دیگری امتحان کنید یا تیکت پشتیبانی ثبت نمایید.</p>
                    </div>
                @else
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach($results as $article)
                            <a href="{{ route('support.article', $article) }}" class="card card-hover p-5 block">
                                <span class="text-xs text-muted">{{ $article->category?->name }}</span>
                                <h3 class="mt-1 font-bold">{{ $article->title }}</h3>
                                <p class="mt-1 text-sm text-muted">{{ \Illuminate\Support\Str::limit($article->excerpt, 110) }}</p>
                            </a>
                        @endforeach
                    </div>
                @endif
            @endif

            <div class="grid gap-6 md:grid-cols-2">
                @foreach($categories as $category)
                    <div class="card p-6">
                        <h2 class="font-extrabold text-lg flex items-center gap-2 mb-4"><span class="inline-flex h-9 w-9 items-center justify-center rounded-xl text-primary2" style="background: color-mix(in srgb, var(--primary) 14%, transparent);"><x-icon name="book" class="w-4.5 h-4.5" /></span> {{ $category->name }}</h2>
                        @if($category->articles->isEmpty())
                            <p class="text-sm text-muted">هنوز مقاله‌ای در این دسته منتشر نشده است.</p>
                        @else
                            <ul class="space-y-2.5">
                                @foreach($category->articles as $article)
                                    <li><a href="{{ route('support.article', $article) }}" class="flex items-start gap-2 text-sm text-muted hover:text-text transition-colors"><x-icon name="arrow-left" class="w-4 h-4 shrink-0 mt-1 text-primary2" /> <span>{{ $article->title }}</span></a></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
            @if($categories->isEmpty())
                <div class="card empty-state"><p>هنوز مقاله‌ای در پایگاه دانش منتشر نشده است.</p></div>
            @endif

            @if($faqs->isNotEmpty())
                <div class="mt-12 max-w-3xl mx-auto">
                    <h2 class="text-xl font-extrabold mb-5 text-center">پرسش‌های متداول</h2>
                    <x-faq-list :faqs="$faqs" />
                    <div class="mt-5 text-center"><a href="{{ route('faq') }}" class="btn btn-secondary btn-sm">مشاهده همه پرسش‌ها</a></div>
                </div>
            @endif
        </div>
    </section>
@endsection
