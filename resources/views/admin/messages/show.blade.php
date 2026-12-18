@extends('layouts.admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">{{ $message->subject ?: 'پیام تماس' }}</h1>
            <p class="text-sm text-muted mt-1">از {{ $message->name }} — {{ jalali_datetime($message->created_at) }}</p>
        </div>
        <a href="{{ route('admin.messages.index') }}" class="btn btn-ghost btn-sm">→ بازگشت به پیام‌ها</a>
    </div>
    <div class="grid gap-5 xl:grid-cols-[1fr_360px] items-start">
        <div class="card p-5 md:p-6">
            <h2 class="font-bold mb-3">متن پیام</h2>
            <p class="text-sm text-muted mb-4">موضوع: {{ $message->subject ?: '—' }}</p>
            <div class="text-sm leading-8 whitespace-pre-line">{{ $message->body }}</div>
            @if($message->admin_note)<div class="mt-4 pt-4 border-t border-line"><p class="text-xs text-muted mb-1">یادداشت مدیر</p><p class="text-sm leading-7">{{ $message->admin_note }}</p></div>@endif
        </div>
        <aside class="space-y-5 xl:sticky xl:top-24">
            <div class="card p-5 text-sm space-y-3">
                <h2 class="font-bold">فرستنده</h2>
                <div><p class="text-xs text-muted">نام</p><p class="font-medium mt-0.5">{{ $message->name }}</p></div>
                <div><p class="text-xs text-muted">ایمیل</p><a href="mailto:{{ $message->email }}" class="font-medium mt-0.5 inline-block" dir="ltr">{{ $message->email }}</a></div>
                @if($message->phone)<div><p class="text-xs text-muted">تلفن</p><p class="font-medium mt-0.5" dir="ltr">{{ $message->phone }}</p></div>@endif
                @if($message->user_id)<div><p class="text-xs text-muted">کاربر ثبت‌شده</p><p class="mt-0.5">#{{ $message->user_id }}</p></div>@endif
            </div>
            <form method="POST" action="{{ route('admin.messages.update', $message) }}" class="card p-5 space-y-3">
                @csrf @method('PUT')
                <h2 class="font-bold">وضعیت پیگیری</h2>
                <div><label class="label text-xs mb-1" for="status">وضعیت</label><select id="status" name="status" class="input input-sm">@foreach(['new' => 'جدید', 'read' => 'خوانده‌شده', 'replied' => 'پاسخ داده‌شده', 'archived' => 'بایگانی'] as $k => $v)<option value="{{ $k }}" @selected($message->status === $k)>{{ $v }}</option>@endforeach</select></div>
                <div><label class="label text-xs mb-1" for="admin_note">یادداشت مدیر</label><textarea id="admin_note" name="admin_note" rows="3" class="input input-sm">{{ $message->admin_note }}</textarea></div>
                <button class="btn btn-primary btn-sm w-full">ذخیره</button>
            </form>
            <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" onsubmit="return confirm('این پیام برای همیشه حذف شود؟')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm w-full text-danger">حذف پیام</button></form>
        </aside>
    </div>
@endsection
