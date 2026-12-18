@extends('layouts.admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div><h1 class="text-2xl font-bold">صفحات سایت</h1><p class="text-sm text-muted mt-1">{{ fa_num($pages->total()) }} صفحه — صفحه اصلی همان صفحه با نامک <bdi dir="ltr">home</bdi> است.</p></div>
        <div class="flex items-center gap-2">
            <form method="GET" class="flex items-center gap-2"><input type="search" name="q" value="{{ request('q') }}" placeholder="جستجو..." class="input input-sm w-44" aria-label="جستجو"><button class="btn btn-ghost btn-sm">جستجو</button></form>
            <a href="{{ route('admin.pages.create') }}" class="btn btn-primary btn-sm">+ افزودن صفحه</a>
        </div>
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>عنوان</th><th>نامک</th><th>قالب</th><th>بخش‌ها</th><th>وضعیت</th><th>سیستمی</th><th>به‌روزرسانی</th><th></th></tr></thead>
                <tbody>
                    @forelse($pages as $page)
                        <tr>
                            <td><a href="{{ route('admin.pages.edit', $page) }}" class="font-bold hover:text-primary2">{{ $page->title }}</a></td>
                            <td class="text-xs" dir="ltr">{{ $page->slug }}</td>
                            <td class="text-xs">{{ $templates[$page->template] ?? $page->template ?? '—' }}</td>
                            <td>{{ fa_num($page->sections_count) }}</td>
                            <td><span class="badge {{ $page->status === 'published' ? 'badge-success' : ($page->status === 'scheduled' ? 'badge-info' : 'badge-warning') }}">{{ ['draft' => 'پیش‌نویس', 'published' => 'منتشرشده', 'scheduled' => 'زمان‌بندی‌شده'][$page->status] ?? $page->status }}</span></td>
                            <td>{{ $page->is_system ? '✓' : '—' }}</td>
                            <td class="text-xs text-muted">{{ jalali($page->updated_at) }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.pages.edit', $page) }}" class="btn btn-secondary btn-xs">ویرایش</a>
                                    <a href="{{ route('admin.pages.preview', $page) }}" target="_blank" class="btn btn-ghost btn-xs">پیش‌نمایش</a>
                                    @if(! $page->is_system && $page->slug !== 'home')
                                        <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" onsubmit="return confirm('صفحه و همه بخش‌های آن حذف شود؟')">@csrf @method('DELETE')<button class="btn btn-ghost btn-xs text-danger">حذف</button></form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty-state"><p>صفحه‌ای یافت نشد.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $pages->links() }}</div>
@endsection
