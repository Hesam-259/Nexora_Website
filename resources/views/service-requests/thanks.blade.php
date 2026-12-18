@extends('layouts.public')

@section('content')
    <section class="container-x py-16 max-w-2xl">
        <div class="card-glass p-8 text-center">
            <div class="mx-auto inline-flex h-14 w-14 items-center justify-center rounded-2xl text-success" style="background: color-mix(in srgb, var(--success) 15%, transparent);">
                <x-icon name="check-circle" class="w-7 h-7" />
            </div>
            <h1 class="mt-5 text-2xl font-extrabold">درخواست خدمات حضوری ثبت شد</h1>
            <p class="mt-2 text-sm text-muted leading-7">کارشناسان Nexora در اولین فرصت با شما تماس می‌گیرند. خدمت حضوری در حال حاضر در شهر {{ $serviceRequest->city }} در دسترس است.</p>
            <div class="mt-6 rounded-xl border border-line p-4" style="background: var(--surface-2);">
                <p class="text-xs text-muted">کد رهگیری درخواست</p>
                <div class="mt-1 flex items-center justify-center gap-2">
                    <span class="font-extrabold text-lg tracking-wider" dir="ltr">{{ $serviceRequest->tracking_code }}</span>
                    <button type="button" class="btn btn-secondary btn-xs" data-copy="{{ $serviceRequest->tracking_code }}"><x-icon name="copy" class="w-3.5 h-3.5" /> کپی</button>
                </div>
            </div>
            <div class="mt-5 flex flex-wrap justify-center gap-2 text-sm">
                <span class="badge badge-muted">وضعیت: {{ $serviceRequest->status_label }}</span>
            </div>
            <div class="mt-7 flex flex-wrap justify-center gap-2">
                <a href="{{ route('track.index') }}" class="btn btn-secondary btn-sm">پیگیری درخواست</a>
                <a href="{{ route('products.index') }}" class="btn btn-primary btn-sm">مشاهده محصولات</a>
            </div>
        </div>
    </section>
@endsection
