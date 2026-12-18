@extends('layouts.customer')

@section('content')
    <div class="mb-4"><a href="{{ route('dashboard.tickets.index') }}" class="text-sm text-muted hover:text-text">→ بازگشت به تیکت‌ها</a></div>
    <div class="grid gap-5 lg:grid-cols-[1fr_300px] items-start">
        <div class="space-y-4">
            @foreach($ticket->messages as $message)
                <div class="card p-5 {{ $message->user_id === auth()->id() ? '' : 'border-primary/40' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold" style="background: var(--surface-2);">{{ mb_substr($message->user?->name ?? 'س', 0, 1) }}</span>
                            <div>
                                <p class="text-sm font-bold">{{ $message->user_id === auth()->id() ? 'شما' : ($message->user?->name ?? 'پشتیبانی') }} @if($message->user_id !== auth()->id())<span class="badge badge-primary ms-1">پشتیبانی Nexora</span>@endif</p>
                                <p class="text-xs text-muted">{{ jalali_datetime($message->created_at) }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="text-sm leading-8 whitespace-pre-line">{{ $message->body }}</div>
                    @if(! empty($message->attachments))
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach($message->attachments as $ai => $att)
                                <a href="{{ route('dashboard.tickets.attachment', [$ticket, $message->id, $ai]) }}" class="badge badge-muted hover:border-primary"><x-icon name="file" class="w-3.5 h-3.5" /> {{ $att['name'] ?? 'پیوست' }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach

            @if($ticket->status !== 'closed')
                <form method="POST" action="{{ route('dashboard.tickets.reply', $ticket) }}" enctype="multipart/form-data" class="card p-5 space-y-3">
                    @csrf
                    <label for="body" class="label">پاسخ شما</label>
                    <textarea id="body" name="body" rows="4" required class="input">{{ old('body') }}</textarea>
                    @error('body')<p class="text-xs text-danger">{{ $message }}</p>@enderror
                    <div class="flex flex-wrap items-center gap-3">
                        <button class="btn btn-primary btn-sm">ارسال پاسخ</button>
                        <input type="file" name="attachments[]" multiple class="input input-sm max-w-xs" accept=".jpg,.jpeg,.png,.webp,.pdf,.zip,.txt,.log,.csv" aria-label="پیوست">
                        @error('attachments')<span class="text-xs text-danger">{{ $message }}</span>@enderror
                    </div>
                </form>
            @else
                <div class="alert alert-info text-sm">این تیکت بسته شده است. برای پیگیری جدید، تیکت تازه ثبت کنید.</div>
            @endif
        </div>

        <aside class="card p-5 text-sm space-y-3 lg:sticky lg:top-24">
            <h1 class="font-extrabold text-base leading-7">{{ $ticket->subject }}</h1>
            <div class="flex justify-between gap-2"><span class="text-muted">شماره</span><bdi dir="ltr" class="font-bold">{{ $ticket->ticket_number }}</bdi></div>
            <div class="flex justify-between gap-2"><span class="text-muted">وضعیت</span><span class="badge badge-primary">{{ $ticket->status_label }}</span></div>
            <div class="flex justify-between gap-2"><span class="text-muted">اولویت</span><span class="badge badge-muted">{{ $ticket->priority_label }}</span></div>
            <div class="flex justify-between gap-2"><span class="text-muted">دسته</span><span>{{ $ticket->category?->name ?? '—' }}</span></div>
            @if($ticket->product)<div class="flex justify-between gap-2"><span class="text-muted">محصول</span><span>{{ $ticket->product->name }}</span></div>@endif
            <div class="flex justify-between gap-2"><span class="text-muted">تاریخ ثبت</span><span>{{ jalali($ticket->created_at) }}</span></div>
            @if($ticket->assignee)<div class="flex justify-between gap-2"><span class="text-muted">کارشناس</span><span>{{ $ticket->assignee->name }}</span></div>@endif
        </aside>
    </div>
@endsection
