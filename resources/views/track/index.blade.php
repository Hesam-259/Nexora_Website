@extends('layouts.public')

@section('content')
    <section class="relative overflow-hidden py-12 sm:py-16 border-b border-line">
        <div class="aurora opacity-60"></div>
        <div class="container-x relative z-10 max-w-3xl">
            <nav class="text-xs text-muted mb-4"><a href="{{ route('home') }}" class="hover:text-text">خانه</a><span class="mx-1.5">/</span><span>پیگیری درخواست</span></nav>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">پیگیری درخواست</h1>
            <p class="section-sub">کد رهگیری بازخورد (FB-...) یا درخواست خدمات حضوری (SR-...) خود را وارد کنید تا وضعیت آن را ببینید.</p>
        </div>
    </section>

    <section class="py-10 sm:py-14">
        <div class="container-x max-w-3xl space-y-6">
            <form method="POST" action="{{ route('track.lookup') }}" class="card p-6 flex flex-col sm:flex-row gap-3 sm:items-end">
                @csrf
                <div class="flex-1">
                    <label for="code" class="label mb-1.5">کد رهگیری</label>
                    <input id="code" name="code" value="{{ $code }}" required placeholder="FB-XXXXXXXX یا SR-..." class="input" dir="ltr" autocomplete="off">
                    @error('code')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn-primary shrink-0">پیگیری وضعیت</button>
            </form>

            @if(session('notFound') && ! $result)
                <div class="alert alert-error">درخواستی با این کد رهگیری پیدا نشد. کد را بررسی کنید و دوباره تلاش کنید.</div>
            @endif

            @if($result)
                <div class="card-glass p-6 sm:p-8">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-xs text-muted">{{ $result['type'] === 'feedback' ? 'بازخورد' : 'درخواست خدمات حضوری' }} — کد <bdi dir="ltr">{{ $result['model']->tracking_code }}</bdi></p>
                            <h2 class="mt-1 text-xl font-extrabold">{{ $result['type'] === 'feedback' ? $result['model']->subject : 'درخواست خدمات حضوری برای '.$result['model']->name }}</h2>
                        </div>
                        <span class="badge badge-primary text-sm px-3 py-1">{{ $result['model']->status_label }}</span>
                    </div>
                    <div class="divider my-5"></div>
                    @if($result['type'] === 'feedback')
                        <dl class="grid gap-3 sm:grid-cols-2 text-sm">
                            <div><dt class="text-muted text-xs">نوع</dt><dd class="font-medium mt-0.5">{{ $result['model']->type_label }}</dd></div>
                            <div><dt class="text-muted text-xs">تاریخ ثبت</dt><dd class="font-medium mt-0.5">{{ jalali_datetime($result['model']->created_at) }}</dd></div>
                        </dl>
                        @if($result['model']->reply)
                            <div class="mt-5 rounded-xl border border-line p-4">
                                <p class="text-sm font-bold mb-1">پاسخ تیم Nexora:</p>
                                <p class="text-sm text-muted leading-7">{{ $result['model']->reply }}</p>
                            </div>
                        @endif
                    @else
                        <dl class="grid gap-3 sm:grid-cols-2 text-sm">
                            <div><dt class="text-muted text-xs">نوع سازمان</dt><dd class="font-medium mt-0.5">{{ $result['model']->organization_type_label }}</dd></div>
                            <div><dt class="text-muted text-xs">شهر</dt><dd class="font-medium mt-0.5">{{ $result['model']->city }}</dd></div>
                            <div><dt class="text-muted text-xs">تاریخ ثبت</dt><dd class="font-medium mt-0.5">{{ jalali_datetime($result['model']->created_at) }}</dd></div>
                            @if($result['model']->quoted_amount !== null)
                                <div><dt class="text-muted text-xs">برآورد هزینه</dt><dd class="font-medium mt-0.5">{{ toman($result['model']->quoted_amount) }}</dd></div>
                            @endif
                            @if($result['model']->scheduled_at)
                                <div><dt class="text-muted text-xs">زمان‌بندی</dt><dd class="font-medium mt-0.5">{{ jalali_datetime($result['model']->scheduled_at) }}</dd></div>
                            @endif
                        </dl>
                        @if($result['model']->events->isNotEmpty())
                            <div class="mt-5">
                                <p class="text-sm font-bold mb-3">تاریخچه وضعیت</p>
                                <ol class="relative border-s border-line ps-5 space-y-4">
                                    @foreach($result['model']->events as $event)
                                        <li class="relative">
                                            <span class="absolute -start-[1.6rem] top-1.5 h-2.5 w-2.5 rounded-full" style="background: var(--primary);"></span>
                                            <p class="text-xs text-muted">{{ jalali_datetime($event->created_at) }}</p>
                                            <p class="text-sm mt-0.5">{{ $event->note ?: config('nexora.service_request_statuses.'.$event->status, $event->status) }}</p>
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif
                    @endif
                </div>
            @endif
        </div>
    </section>
@endsection
