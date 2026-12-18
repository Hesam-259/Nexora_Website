@extends('layouts.public')

@section('content')
    <section class="relative overflow-hidden py-14 sm:py-16 border-b border-line">
        <div class="aurora opacity-60"></div>
        <div class="container-x relative z-10 max-w-4xl">
            <nav class="text-xs text-muted mb-4"><a href="{{ route('home') }}" class="hover:text-text">خانه</a><span class="mx-1.5">/</span><span>پرسش‌های متداول</span></nav>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">{{ $page?->title ?? 'پرسش‌های متداول' }}</h1>
            @if($page?->excerpt)<p class="section-sub">{{ $page->excerpt }}</p>@endif
            <form method="GET" action="{{ route('support.index') }}" class="mt-6 max-w-lg flex gap-2">
                <input type="search" name="q" placeholder="جستجو در پایگاه دانش..." class="input" aria-label="جستجو">
                <button class="btn btn-primary btn-sm shrink-0">جستجو</button>
            </form>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="container-x max-w-4xl space-y-10">
            @forelse($categories as $category)
                @if($category->faqs->isNotEmpty())
                    <div>
                        <h2 class="text-xl font-extrabold mb-4 flex items-center gap-2"><span class="inline-block h-5 w-1 rounded-full" style="background: linear-gradient(var(--primary), var(--accent));"></span> {{ $category->name }}</h2>
                        <x-faq-list :faqs="$category->faqs" />
                    </div>
                @endif
            @empty
            @endforelse
            @if($uncategorized->isNotEmpty())
                <div>
                    <h2 class="text-xl font-extrabold mb-4">پرسش‌های دیگر</h2>
                    <x-faq-list :faqs="$uncategorized" />
                </div>
            @endif
            @if($categories->sum(fn ($c) => $c->faqs->count()) === 0 && $uncategorized->isEmpty())
                <div class="card empty-state">
                    <p class="font-medium">هنوز پرسشی منتشر نشده است.</p>
                    <a href="{{ route('contact') }}" class="btn btn-secondary btn-sm mt-4">پرسش خود را از ما بپرسید</a>
                </div>
            @endif
            <div class="card-glass p-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="font-bold">پاسخ سؤالتان را پیدا نکردید؟</p>
                    <p class="text-sm text-muted mt-1">در مرکز پشتیبانی تیکت ثبت کنید یا پیام بفرستید.</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('support.index') }}" class="btn btn-secondary btn-sm">مرکز پشتیبانی</a>
                    <a href="{{ route('contact') }}" class="btn btn-primary btn-sm">تماس با ما</a>
                </div>
            </div>
        </div>
    </section>
@endsection
