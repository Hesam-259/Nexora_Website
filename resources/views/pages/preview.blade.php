@extends('layouts.public')

@section('content')
    <div class="sticky top-16 z-30 border-b border-line px-4 py-2 text-center text-xs" style="background: color-mix(in srgb, var(--warning) 16%, var(--bg-2));">
        حالت پیش‌نمایش — وضعیت صفحه: <strong>{{ ['draft' => 'پیش‌نویس', 'published' => 'منتشرشده', 'scheduled' => 'زمان‌بندی‌شده'][$page->status] ?? $page->status }}</strong>
        — این نمایش برای بازدیدکنندگان عمومی در دسترس نیست.
        <a href="{{ route('admin.pages.edit', $page) }}" class="underline ms-2">بازگشت به ویرایش</a>
    </div>
    @if($page->sections->isNotEmpty())
        @include('partials.render-sections', ['sections' => $page->sections])
    @endif
    @if($page->content)
        <section class="py-10"><div class="container-x max-w-4xl prose-fa">{!! $page->content !!}</div></section>
    @endif
    @if($page->sections->isEmpty() && ! $page->content)
        <div class="container-x py-16"><div class="card empty-state">این صفحه هنوز محتوایی ندارد.</div></div>
    @endif
@endsection
