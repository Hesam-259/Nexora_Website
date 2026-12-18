@extends('layouts.public')

@section('content')
    <section class="container-x py-16 max-w-2xl">
        <div class="card-glass p-8 text-center">
            <div class="mx-auto inline-flex h-14 w-14 items-center justify-center rounded-2xl text-success" style="background: color-mix(in srgb, var(--success) 15%, transparent);">
                <x-icon name="check-circle" class="w-7 h-7" />
            </div>
            <h1 class="mt-5 text-2xl font-extrabold">بازخورد شما ثبت شد</h1>
            <p class="mt-2 text-sm text-muted leading-7">از اینکه وقت گذاشتید و نظرتان را با ما در میان گذاشتید سپاسگزاریم. تیم Nexora آن را بررسی می‌کند.</p>
            <div class="mt-6 rounded-xl border border-line p-4" style="background: var(--surface-2);">
                <p class="text-xs text-muted">کد رهگیری شما</p>
                <div class="mt-1 flex items-center justify-center gap-2">
                    <span class="font-extrabold text-lg tracking-wider" dir="ltr">{{ $feedback->tracking_code }}</span>
                    <button type="button" class="btn btn-secondary btn-xs" data-copy="{{ $feedback->tracking_code }}"><x-icon name="copy" class="w-3.5 h-3.5" /> کپی</button>
                </div>
                <p class="mt-2 text-xs text-muted">این کد را نگه دارید تا بتوانید وضعیت را پیگیری کنید.</p>
            </div>
            <div class="mt-5 flex flex-wrap justify-center gap-2 text-sm">
                <span class="badge badge-muted">نوع: {{ $feedback->type_label }}</span>
                <span class="badge badge-primary">وضعیت: {{ $feedback->status_label }}</span>
            </div>
            @if($feedback->reply)
                <div class="mt-6 text-start rounded-xl border border-line p-4">
                    <p class="text-sm font-bold mb-1">پاسخ پشتیبانی:</p>
                    <p class="text-sm text-muted leading-7">{{ $feedback->reply }}</p>
                </div>
            @endif
            <div class="mt-7 flex flex-wrap justify-center gap-2">
                <a href="{{ route('track.index') }}" class="btn btn-secondary btn-sm">پیگیری درخواست</a>
                <a href="{{ route('products.index') }}" class="btn btn-primary btn-sm">مشاهده محصولات</a>
            </div>
        </div>
    </section>
@endsection
