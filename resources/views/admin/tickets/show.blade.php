@extends('layouts.admin')

@section('content')
    @php $canManage = auth()->user()->hasPermission('tickets.manage'); @endphp
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">{{ $ticket->subject }}</h1>
            <p class="text-sm text-muted mt-1">تیکت <bdi dir="ltr">{{ $ticket->ticket_number }}</bdi> — {{ $ticket->user?->name }} (<bdi dir="ltr">{{ $ticket->user?->email }}</bdi>) — {{ jalali_datetime($ticket->created_at) }}</p>
        </div>
        <a href="{{ route('admin.tickets.index') }}" class="btn btn-ghost btn-sm">→ بازگشت به تیکت‌ها</a>
    </div>

    <div class="grid gap-5 xl:grid-cols-[1fr_340px] items-start">
        <div class="space-y-4">
            @foreach($ticket->messages as $message)
                <div class="card p-5 {{ $message->is_internal_note ? 'border-warning/60' : '' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold" style="background: var(--surface-2);">{{ mb_substr($message->user?->name ?? 'س', 0, 1) }}</span>
                            <div>
                                <p class="text-sm font-bold">{{ $message->user?->name ?? 'سیستم' }} <span class="text-xs text-muted font-normal">({{ $message->user_id === $ticket->user_id ? 'مشتری' : 'کارشناس' }})</span></p>
                                <p class="text-xs text-muted">{{ jalali_datetime($message->created_at) }}</p>
                            </div>
                        </div>
                        @if($message->is_internal_note)<span class="badge badge-warning">یادداشت داخلی (برای مشتری نمایش داده نمی‌شود)</span>@endif
                    </div>
                    <div class="text-sm leading-8 whitespace-pre-line">{{ $message->body }}</div>
                    @if(! empty($message->attachments))
                        <div class="mt-3 flex flex-wrap gap-2">@foreach($message->attachments as $ai => $att)<a href="{{ route('admin.tickets.attachment', [$ticket, $message->id, $ai]) }}" class="badge badge-muted hover:border-primary"><x-icon name="file" class="w-3.5 h-3.5" /> {{ $att['name'] ?? 'پیوست' }}</a>@endforeach</div>
                    @endif
                </div>
            @endforeach

            @if($canManage)
                <form method="POST" action="{{ route('admin.tickets.reply', $ticket) }}" enctype="multipart/form-data" class="card p-5 space-y-3">
                    @csrf
                    <label for="body" class="label">پاسخ به مشتری</label>
                    <textarea id="body" name="body" rows="5" required class="input">{{ old('body') }}</textarea>
                    @error('body')<p class="text-xs text-danger">{{ $message }}</p>@enderror
                    <div class="flex flex-wrap items-center gap-4">
                        <label class="flex items-center gap-2 text-sm cursor-pointer"><input type="checkbox" name="is_internal_note" value="1" class="checkbox" @checked(old('is_internal_note'))> یادداشت داخلی (ارسال به مشتری نمی‌شود)</label>
                        <input type="file" name="attachments[]" multiple class="input input-sm max-w-xs" accept=".jpg,.jpeg,.png,.webp,.pdf,.zip,.txt,.log,.csv" aria-label="پیوست">
                        <button class="btn btn-primary btn-sm">ارسال</button>
                    </div>
                </form>
            @endif
        </div>

        <aside class="space-y-5 xl:sticky xl:top-24">
            @if($canManage)
                <form method="POST" action="{{ route('admin.tickets.update', $ticket) }}" class="card p-5 space-y-3">
                    @csrf @method('PUT')
                    <h2 class="font-bold">تنظیمات تیکت</h2>
                    <div><label class="label text-xs mb-1" for="status">وضعیت</label><select id="status" name="status" class="input input-sm">@foreach(config('nexora.ticket_statuses') as $k => $v)<option value="{{ $k }}" @selected($ticket->status === $k)>{{ $v }}</option>@endforeach</select></div>
                    <div><label class="label text-xs mb-1" for="priority">اولویت</label><select id="priority" name="priority" class="input input-sm">@foreach(config('nexora.ticket_priorities') as $k => $v)<option value="{{ $k }}" @selected($ticket->priority === $k)>{{ $v }}</option>@endforeach</select></div>
                    <div><label class="label text-xs mb-1" for="assigned_to">کارشناس</label><select id="assigned_to" name="assigned_to" class="input input-sm"><option value="">— بدون کارشناس —</option>@foreach($staff as $s)<option value="{{ $s->id }}" @selected($ticket->assigned_to === $s->id)>{{ $s->name }}</option>@endforeach</select></div>
                    <div><label class="label text-xs mb-1" for="category_id">دسته</label><select id="category_id" name="category_id" class="input input-sm"><option value="">—</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected($ticket->category_id === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                    <button class="btn btn-primary btn-sm w-full">ذخیره</button>
                </form>
            @endif
            <div class="card p-5 text-sm space-y-3">
                <h2 class="font-bold">اطلاعات</h2>
                <div class="flex justify-between gap-2"><span class="text-muted">وضعیت</span><span class="badge badge-primary">{{ $ticket->status_label }}</span></div>
                <div class="flex justify-between gap-2"><span class="text-muted">اولویت</span><span class="badge badge-muted">{{ $ticket->priority_label }}</span></div>
                <div class="flex justify-between gap-2"><span class="text-muted">محصول</span><span>{{ $ticket->product?->name ?? '—' }}</span></div>
                <div class="flex justify-between gap-2"><span class="text-muted">کاربر</span><span>{{ $ticket->user?->name }}</span></div>
                @if($ticket->order_id)<div class="flex justify-between gap-2"><span class="text-muted">سفارش</span><span>#{{ $ticket->order_id }}</span></div>@endif
            </div>
        </aside>
    </div>
@endsection
