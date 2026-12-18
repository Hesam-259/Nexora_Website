@extends('layouts.admin')

@section('content')
    <div class="mb-6"><h1 class="text-2xl font-bold">پیام‌های تماس</h1><p class="text-sm text-muted mt-1">{{ fa_num($messages->total()) }} پیام از فرم تماس</p></div>
    <form method="GET" class="card p-4 mb-5 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-48"><label class="label text-xs mb-1" for="q">جستجو</label><input id="q" name="q" value="{{ request('q') }}" placeholder="نام، ایمیل، تلفن، موضوع" class="input input-sm"></div>
        <div><label class="label text-xs mb-1" for="status">وضعیت</label><select id="status" name="status" class="input input-sm"><option value="">همه</option>@foreach(['new' => 'جدید', 'read' => 'خوانده‌شده', 'replied' => 'پاسخ داده‌شده', 'archived' => 'بایگانی'] as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
        <button class="btn btn-secondary btn-sm">فیلتر</button>
    </form>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>فرستنده</th><th>موضوع</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
                <tbody>
                    @forelse($messages as $message)
                        <tr>
                            <td><p class="font-bold">{{ $message->name }}</p><p class="text-xs text-muted" dir="ltr">{{ $message->email }} @if($message->phone) — {{ $message->phone }}@endif</p></td>
                            <td><a href="{{ route('admin.messages.show', $message) }}" class="font-medium hover:text-primary2 {{ $message->status === 'new' ? 'font-bold' : '' }}">{{ $message->subject ?: 'بدون موضوع' }}</a></td>
                            <td><span class="badge {{ $message->status === 'new' ? 'badge-warning' : ($message->status === 'replied' ? 'badge-success' : 'badge-muted') }}">{{ ['new' => 'جدید', 'read' => 'خوانده‌شده', 'replied' => 'پاسخ داده‌شده', 'archived' => 'بایگانی'][$message->status] ?? $message->status }}</span></td>
                            <td class="text-xs text-muted whitespace-nowrap">{{ jalali_datetime($message->created_at) }}</td>
                            <td><a href="{{ route('admin.messages.show', $message) }}" class="btn btn-secondary btn-xs">مشاهده</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty-state"><p>پیامی دریافت نشده است.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $messages->links() }}</div>
@endsection
