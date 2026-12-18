@extends('layouts.customer')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <p class="text-sm text-muted">تیکت‌های پشتیبانی شما — {{ fa_num($tickets->total()) }} مورد</p>
        <a href="{{ route('dashboard.tickets.create') }}" class="btn btn-primary btn-sm">+ ثبت تیکت جدید</a>
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table table-responsive-stack">
                <thead><tr><th>شماره</th><th>موضوع</th><th>دسته</th><th>اولویت</th><th>وضعیت</th><th>آخرین به‌روزرسانی</th><th></th></tr></thead>
                <tbody>
                    @forelse($tickets as $ticket)
                        <tr>
                            <td data-label="شماره"><bdi dir="ltr" class="text-xs font-bold">{{ $ticket->ticket_number }}</bdi></td>
                            <td data-label="موضوع"><a href="{{ route('dashboard.tickets.show', $ticket) }}" class="font-medium hover:text-primary2">{{ $ticket->subject }}</a></td>
                            <td data-label="دسته">{{ $ticket->category?->name ?? '—' }}</td>
                            <td data-label="اولویت"><span class="badge {{ $ticket->priority === 'urgent' ? 'badge-danger' : ($ticket->priority === 'high' ? 'badge-warning' : 'badge-muted') }}">{{ $ticket->priority_label }}</span></td>
                            <td data-label="وضعیت"><span class="badge {{ in_array($ticket->status, ['resolved', 'closed']) ? 'badge-muted' : ($ticket->status === 'answered' ? 'badge-success' : 'badge-primary') }}">{{ $ticket->status_label }}</span></td>
                            <td data-label="آخرین به‌روزرسانی">{{ jalali($ticket->last_reply_at ?? $ticket->created_at) }}</td>
                            <td><a href="{{ route('dashboard.tickets.show', $ticket) }}" class="btn btn-secondary btn-xs">مشاهده</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><p class="font-medium text-text">هنوز تیکتی ثبت نکرده‌اید.</p><a href="{{ route('dashboard.tickets.create') }}" class="btn btn-primary btn-sm mt-3">ثبت تیکت جدید</a></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $tickets->links() }}</div>
@endsection
