@extends('layouts.admin')

@section('content')
    <div class="mb-6"><h1 class="text-2xl font-bold">تیکت‌های پشتیبانی</h1><p class="text-sm text-muted mt-1">{{ fa_num($tickets->total()) }} تیکت</p></div>
    <form method="GET" class="card p-4 mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5 items-end">
        <div class="lg:col-span-2"><label class="label text-xs mb-1" for="q">جستجو</label><input id="q" name="q" value="{{ request('q') }}" placeholder="موضوع، شماره تیکت، کاربر" class="input input-sm"></div>
        <div><label class="label text-xs mb-1" for="status">وضعیت</label><select id="status" name="status" class="input input-sm"><option value="">همه</option>@foreach(config('nexora.ticket_statuses') as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="label text-xs mb-1" for="priority">اولویت</label><select id="priority" name="priority" class="input input-sm"><option value="">همه</option>@foreach(config('nexora.ticket_priorities') as $k => $v)<option value="{{ $k }}" @selected(request('priority') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="label text-xs mb-1" for="assigned">واگذاری</label><select id="assigned" name="assigned" class="input input-sm"><option value="">همه</option><option value="me" @selected(request('assigned') === 'me')>به من واگذارشده</option><option value="none" @selected(request('assigned') === 'none')>بدون کارشناس</option></select></div>
        <div class="flex gap-2 lg:col-span-5"><button class="btn btn-primary btn-sm">فیلتر</button><a href="{{ route('admin.tickets.index') }}" class="btn btn-ghost btn-sm">پاک کردن</a></div>
    </form>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>شماره</th><th>موضوع</th><th>کاربر</th><th>دسته</th><th>اولویت</th><th>وضعیت</th><th>کارشناس</th><th>آخرین پاسخ</th><th></th></tr></thead>
                <tbody>
                    @forelse($tickets as $ticket)
                        <tr>
                            <td class="text-xs font-bold" dir="ltr">{{ $ticket->ticket_number }}</td>
                            <td><a href="{{ route('admin.tickets.show', $ticket) }}" class="font-bold hover:text-primary2">{{ $ticket->subject }}</a></td>
                            <td>{{ $ticket->user?->name }}</td>
                            <td class="text-xs">{{ $ticket->category?->name ?? '—' }}</td>
                            <td><span class="badge {{ $ticket->priority === 'urgent' ? 'badge-danger' : ($ticket->priority === 'high' ? 'badge-warning' : 'badge-muted') }}">{{ $ticket->priority_label }}</span></td>
                            <td><span class="badge {{ in_array($ticket->status, ['resolved', 'closed']) ? 'badge-muted' : ($ticket->status === 'answered' ? 'badge-success' : 'badge-primary') }}">{{ $ticket->status_label }}</span></td>
                            <td class="text-xs">{{ $ticket->assignee?->name ?? '—' }}</td>
                            <td class="text-xs text-muted whitespace-nowrap">{{ jalali($ticket->last_reply_at ?? $ticket->created_at) }}</td>
                            <td><a href="{{ route('admin.tickets.show', $ticket) }}" class="btn btn-secondary btn-xs">مشاهده</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><div class="empty-state"><p>تیکتی یافت نشد.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $tickets->links() }}</div>
@endsection
