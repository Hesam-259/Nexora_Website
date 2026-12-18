@extends('layouts.admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">بازخورد <bdi dir="ltr">{{ $feedback->tracking_code }}</bdi></h1>
            <p class="text-sm text-muted mt-1">{{ $feedback->subject ?: 'بدون موضوع' }} — {{ jalali_datetime($feedback->created_at) }}</p>
        </div>
        <a href="{{ route('admin.feedback.index') }}" class="btn btn-ghost btn-sm">→ بازگشت به بازخوردها</a>
    </div>
    <div class="grid gap-5 xl:grid-cols-[1fr_360px] items-start">
        <div class="space-y-5">
            <div class="card p-5 md:p-6">
                <h2 class="font-bold mb-3">متن بازخورد</h2>
                <div class="text-sm leading-8 whitespace-pre-line">{{ $feedback->body }}</div>
                @if(! empty($feedback->attachments))
                    <div class="mt-4 pt-4 border-t border-line">
                        <p class="text-xs text-muted mb-2">پیوست‌ها</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach($feedback->attachments as $i => $att)
                                <a href="{{ route('admin.feedback.attachment', [$feedback, $i]) }}" class="btn btn-secondary btn-xs"><x-icon name="download" class="w-3.5 h-3.5" /> {{ $att['name'] ?? 'پیوست '.($i + 1) }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
            <form method="POST" action="{{ route('admin.feedback.update', $feedback) }}" class="card p-5 md:p-6 space-y-4" onsubmit="return confirm('تغییرات بازخورد ذخیره شود؟ در صورت ثبت پاسخ، اعلان برای کاربر ارسال می‌شود.')">
                @csrf @method('PUT')
                <h2 class="font-bold">پاسخ و وضعیت</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label mb-1.5" for="type">نوع</label><select id="type" name="type" class="input">@foreach(config('nexora.feedback_types') as $k => $v)<option value="{{ $k }}" @selected($feedback->type === $k)>{{ $v }}</option>@endforeach</select></div>
                    <div><label class="label mb-1.5" for="status">وضعیت</label><select id="status" name="status" class="input">@foreach(config('nexora.feedback_statuses') as $k => $v)<option value="{{ $k }}" @selected($feedback->status === $k)>{{ $v }}</option>@endforeach</select></div>
                </div>
                <label class="flex items-center gap-2 text-sm cursor-pointer"><input type="checkbox" name="is_useful" value="1" class="checkbox" @checked($feedback->is_useful)> این بازخورد مفید بوده است</label>
                <div><label class="label mb-1.5" for="reply">پاسخ به کاربر (در صورت ثبت، برای کاربر اعلان ارسال می‌شود)</label><textarea id="reply" name="reply" rows="4" class="input" maxlength="3000">{{ old('reply', $feedback->reply) }}</textarea></div>
                <div><label class="label mb-1.5" for="admin_note">یادداشت داخلی مدیر</label><textarea id="admin_note" name="admin_note" rows="2" class="input" maxlength="3000">{{ old('admin_note', $feedback->admin_note) }}</textarea></div>
                <div class="flex items-center gap-3">
                    <button class="btn btn-primary btn-sm">ذخیره</button>
                    <button type="submit" form="delete-feedback" class="btn btn-ghost btn-sm text-danger">حذف بازخورد</button>
                </div>
            </form>
            <form id="delete-feedback" method="POST" action="{{ route('admin.feedback.destroy', $feedback) }}" onsubmit="return confirm('بازخورد و پیوست‌های آن برای همیشه حذف شود؟')">@csrf @method('DELETE')</form>
        </div>
        <aside class="card p-5 text-sm space-y-3 xl:sticky xl:top-24">
            <h2 class="font-bold">اطلاعات فرستنده</h2>
            <div class="flex justify-between gap-2"><span class="text-muted">نوع</span><span class="badge badge-muted">{{ config('nexora.feedback_types.'.$feedback->type, $feedback->type) }}</span></div>
            <div class="flex justify-between gap-2"><span class="text-muted">وضعیت</span><span class="badge badge-primary">{{ config('nexora.feedback_statuses.'.$feedback->status, $feedback->status) }}</span></div>
            <div class="flex justify-between gap-2"><span class="text-muted">فرستنده</span><span>{{ $feedback->user?->name ?? ($feedback->name ?: 'ناشناس') }}</span></div>
            @if($feedback->email)<div class="flex justify-between gap-2"><span class="text-muted">ایمیل</span><bdi dir="ltr" class="text-xs">{{ $feedback->email }}</bdi></div>@endif
            @if($feedback->phone)<div class="flex justify-between gap-2"><span class="text-muted">تلفن</span><bdi dir="ltr" class="text-xs">{{ $feedback->phone }}</bdi></div>@endif
            @if($feedback->product)<div class="flex justify-between gap-2"><span class="text-muted">محصول</span><span>{{ $feedback->product->name }}</span></div>@endif
            @if($feedback->page_url)<div class="text-xs"><span class="text-muted block mb-1">صفحه مرتبط</span><bdi dir="ltr" class="break-all">{{ $feedback->page_url }}</bdi></div>@endif
        </aside>
    </div>
@endsection
