@extends('layouts.admin')

@section('content')
    <div class="mb-6"><h1 class="text-2xl font-bold">کتابخانه رسانه</h1><p class="text-sm text-muted mt-1">{{ fa_num($media->total()) }} فایل</p></div>

    <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="card p-5 mb-5 grid gap-4 md:grid-cols-4 items-end">
        @csrf
        <div class="md:col-span-2">
            <label class="label text-xs mb-1" for="files">فایل‌ها (حداکثر ۱۰ فایل)</label>
            <input id="files" type="file" name="files[]" multiple required class="input input-sm pt-1" accept="image/*,.pdf,.zip,.doc,.docx,.xls,.xlsx,.txt,.csv">
            <p class="text-xs text-muted mt-1">تصویر: JPG/PNG/WebP/GIF/SVG تا ۴ مگابایت — سند: PDF/ZIP/Office تا ۱۰ مگابایت.</p>
        </div>
        <div><label class="label text-xs mb-1" for="kind">نوع</label><select id="kind" name="kind" class="input input-sm"><option value="image">تصویر</option><option value="document">سند</option></select></div>
        <div><label class="label text-xs mb-1" for="alt">متن جایگزین (alt)</label><input id="alt" name="alt" class="input input-sm"></div>
        <div class="md:col-span-4"><button class="btn btn-primary btn-sm">بارگذاری</button></div>
    </form>

    <form method="GET" class="flex flex-wrap items-center gap-2 mb-4">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="جستجو در نام یا متن جایگزین..." class="input input-sm w-64" aria-label="جستجو">
        <select name="type" class="input input-sm w-36" aria-label="نوع فایل"><option value="">همه فایل‌ها</option><option value="image" @selected(request('type') === 'image')>تصاویر</option><option value="document" @selected(request('type') === 'document')>اسناد</option></select>
        <button class="btn btn-secondary btn-sm">فیلتر</button>
    </form>

    @if($media->isEmpty())
        <div class="card empty-state"><x-icon name="eye" class="w-12 h-12 opacity-40" /><p class="mt-3">هنوز فایلی در کتابخانه رسانه نیست.</p></div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach($media as $item)
                <div class="card overflow-hidden flex flex-col">
                    @if($item->is_image)
                        <img src="{{ $item->url }}" alt="{{ $item->alt ?: $item->original_name }}" class="aspect-[16/10] w-full object-cover" style="background: var(--surface-2);">
                    @else
                        <div class="aspect-[16/10] w-full flex flex-col items-center justify-center gap-2 text-muted" style="background: var(--surface-2);">
                            <x-icon name="file" class="w-10 h-10 opacity-50" />
                            <span class="text-xs" dir="ltr">{{ strtoupper(pathinfo($item->original_name ?? $item->filename, PATHINFO_EXTENSION)) }}</span>
                        </div>
                    @endif
                    <div class="p-3 flex-1 flex flex-col gap-2 text-xs">
                        <p class="font-medium truncate" title="{{ $item->original_name ?? $item->filename }}" dir="ltr">{{ $item->original_name ?? $item->filename }}</p>
                        <p class="text-muted">{{ fa_num(number_format($item->size / 1024, 0)) }} کیلوبایت — {{ jalali($item->created_at) }}</p>
                        <details>
                            <summary class="cursor-pointer text-primary2">ویرایش اطلاعات</summary>
                            <form method="POST" action="{{ route('admin.media.update', $item) }}" class="mt-2 space-y-2">
                                @csrf @method('PUT')
                                <input name="title" value="{{ $item->title }}" placeholder="عنوان" class="input input-sm" aria-label="عنوان">
                                <input name="alt" value="{{ $item->alt }}" placeholder="متن جایگزین" class="input input-sm" aria-label="متن جایگزین">
                                <button class="btn btn-secondary btn-xs w-full">ذخیره</button>
                            </form>
                        </details>
                        <div class="flex items-center gap-1 mt-auto pt-2 border-t border-line">
                            <button type="button" class="btn btn-secondary btn-xs" data-copy="{{ $item->url }}">کپی آدرس</button>
                            <a href="{{ $item->url }}" target="_blank" rel="noopener" class="btn btn-ghost btn-xs">بازکردن</a>
                            <form method="POST" action="{{ route('admin.media.destroy', $item) }}" class="ms-auto" onsubmit="return confirm('این فایل حذف شود؟ اگر در صفحه‌ها استفاده شده، آدرس آن دیگر کار نمی‌کند.')">@csrf @method('DELETE')<button class="btn btn-ghost btn-xs text-danger">حذف</button></form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-5">{{ $media->links() }}</div>
    @endif
@endsection
