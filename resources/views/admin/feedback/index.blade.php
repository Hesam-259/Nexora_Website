@extends('layouts.admin')

@section('content')
    <div class="mb-6"><h1 class="text-2xl font-bold">بازخورد و پیشنهادها</h1><p class="text-sm text-muted mt-1">{{ fa_num($feedbacks->total()) }} مورد</p></div>
    <form method="GET" class="card p-4 mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5 items-end">
        <div class="lg:col-span-2"><label class="label text-xs mb-1" for="q">جستجو</label><input id="q" name="q" value="{{ request('q') }}" placeholder="موضوع، کد رهگیری، متن" class="input input-sm"></div>
        <div><label class="label text-xs mb-1" for="type">نوع</label><select id="type" name="type" class="input input-sm"><option value="">همه</option>@foreach(config('nexora.feedback_types') as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="label text-xs mb-1" for="status">وضعیت</label><select id="status" name="status" class="input input-sm"><option value="">همه</option>@foreach(config('nexora.feedback_statuses') as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="flex gap-2"><button class="btn btn-primary btn-sm">فیلتر</button><a href="{{ route('admin.feedback.index') }}" class="btn btn-ghost btn-sm">پاک کردن</a></div>
    </form>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>کد</th><th>موضوع</th><th>نوع</th><th>کاربر / فرستنده</th><th>محصول</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
                <tbody>
                    @forelse($feedbacks as $fb)
                        <tr>
                            <td class="text-xs font-bold" dir="ltr">{{ $fb->tracking_code }}</td>
                            <td><a href="{{ route('admin.feedback.show', $fb) }}" class="font-bold hover:text-primary2">{{ $fb->subject ?: '—' }}</a></td>
                            <td><span class="badge badge-muted">{{ config('nexora.feedback_types.'.$fb->type, $fb->type) }}</span></td>
                            <td>{{ $fb->user?->name ?? ($fb->name ?: 'ناشناس') }} @if($fb->email)<span class="block text-xs text-muted" dir="ltr">{{ $fb->email }}</span>@endif</td>
                            <td class="text-xs">{{ $fb->product?->name ?? '—' }}</td>
                            <td><span class="badge {{ in_array($fb->status, ['resolved', 'planned']) ? 'badge-success' : ($fb->status === 'rejected' ? 'badge-muted' : 'badge-primary') }}">{{ config('nexora.feedback_statuses.'.$fb->status, $fb->status) }}</span></td>
                            <td class="text-xs text-muted whitespace-nowrap">{{ jalali($fb->created_at) }}</td>
                            <td><a href="{{ route('admin.feedback.show', $fb) }}" class="btn btn-secondary btn-xs">مشاهده</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty-state"><p>بازخوردی ثبت نشده است.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $feedbacks->links() }}</div>
@endsection
