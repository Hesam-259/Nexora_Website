@extends('layouts.admin')

@section('content')
    @php
        $itemFields = function ($item, $allItems, $routeOptions, $currentId = null) {
            return compact('item', 'allItems', 'routeOptions', 'currentId');
        };
    @endphp
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">ویرایش منو: {{ $menu->name }}</h1>
            <p class="text-sm text-muted mt-1">نامک: <bdi dir="ltr">{{ $menu->slug }}</bdi> — آیتم‌ها به ترتیب «ترتیب نمایش» (عدد کوچک‌تر بالاتر) نمایش داده می‌شوند.</p>
        </div>
        <a href="{{ route('admin.menus.index') }}" class="btn btn-ghost btn-sm">→ بازگشت به منوها</a>
    </div>

    <form method="POST" action="{{ route('admin.menus.update', $menu) }}" class="card p-5 mb-6 flex flex-wrap items-end gap-3 max-w-2xl">
        @csrf @method('PUT')
        <div class="flex-1 min-w-48"><label class="label text-xs mb-1" for="name">نام منو</label><input id="name" name="name" value="{{ old('name', $menu->name) }}" required class="input input-sm"></div>
        <button class="btn btn-secondary btn-sm">ذخیره نام</button>
    </form>

    @foreach($items as $item)
        @php $editFields = $itemFields($item, $allItems, $routeOptions, $item->id); @endphp
        <div class="card p-5 mb-4">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-bold">{{ $item->title }}</span>
                    @if(! $item->is_visible)<span class="badge badge-warning">مخفی</span>@endif
                    <span class="badge badge-muted text-[10px]" dir="ltr">{{ $item->route_name ?: ($item->url ?: '#') }}</span>
                </div>
                <form method="POST" action="{{ route('admin.menus.items.delete', [$menu, $item]) }}" onsubmit="return confirm('این آیتم منو حذف شود؟')">@csrf @method('DELETE')<button class="btn btn-ghost btn-xs text-danger">حذف</button></form>
            </div>
            <form method="POST" action="{{ route('admin.menus.items.update', [$menu, $item]) }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 items-end">
                @csrf @method('PUT')
                <div><label class="label text-xs mb-1">عنوان *</label><input name="title" value="{{ $item->title }}" required class="input input-sm"></div>
                <div><label class="label text-xs mb-1">مسیر داخلی</label><select name="route_name" class="input input-sm">@foreach($routeOptions as $rn => $rl)<option value="{{ $rn }}" @selected(($item->route_name ?? '') === $rn)>{{ $rl }}</option>@endforeach</select></div>
                <div><label class="label text-xs mb-1">یا آدرس دلخواه (لینک خارجی/نسبی)</label><input name="url" value="{{ $item->url }}" class="input input-sm" dir="ltr" placeholder="/products یا https://..."></div>
                <div><label class="label text-xs mb-1">والد</label><select name="parent_id" class="input input-sm"><option value="">— بدون والد (سطح اول) —</option>@foreach($allItems->whereNull('parent_id') as $parent)@continue($parent->id === $item->id)<option value="{{ $parent->id }}" @selected($item->parent_id === $parent->id)>{{ $parent->title }}</option>@endforeach</select></div>
                <div><label class="label text-xs mb-1">باز شدن در</label><select name="target" class="input input-sm"><option value="_self" @selected($item->target === '_self')>همین صفحه</option><option value="_blank" @selected($item->target === '_blank')>صفحه جدید</option></select></div>
                <div><label class="label text-xs mb-1">آیکون (نام آیکون)</label><input name="icon" value="{{ $item->icon }}" class="input input-sm" dir="ltr" placeholder="home, box, ..."></div>
                <div><label class="label text-xs mb-1">ترتیب نمایش</label><input name="sort_order" type="number" min="0" value="{{ $item->sort_order }}" class="input input-sm" dir="ltr"></div>
                <div class="flex items-center gap-3">
                    <label class="flex items-center gap-2 text-sm cursor-pointer"><input type="checkbox" name="is_visible" value="1" class="checkbox" @checked($item->is_visible)> نمایش</label>
                    <button class="btn btn-secondary btn-sm">ذخیره</button>
                </div>
            </form>

            @foreach($item->children as $child)
                <div class="ms-6 mt-4 rounded-xl border border-line p-4" style="background: var(--surface-2);">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs text-muted">زیرمنو:</span>
                            <span class="font-bold text-sm">{{ $child->title }}</span>
                            @if(! $child->is_visible)<span class="badge badge-warning">مخفی</span>@endif
                        </div>
                        <form method="POST" action="{{ route('admin.menus.items.delete', [$menu, $child]) }}" onsubmit="return confirm('این زیرمنو حذف شود؟')">@csrf @method('DELETE')<button class="btn btn-ghost btn-xs text-danger">حذف</button></form>
                    </div>
                    <form method="POST" action="{{ route('admin.menus.items.update', [$menu, $child]) }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 items-end">
                        @csrf @method('PUT')
                        <div><label class="label text-xs mb-1">عنوان *</label><input name="title" value="{{ $child->title }}" required class="input input-sm"></div>
                        <div><label class="label text-xs mb-1">مسیر داخلی</label><select name="route_name" class="input input-sm">@foreach($routeOptions as $rn => $rl)<option value="{{ $rn }}" @selected(($child->route_name ?? '') === $rn)>{{ $rl }}</option>@endforeach</select></div>
                        <div><label class="label text-xs mb-1">یا آدرس دلخواه</label><input name="url" value="{{ $child->url }}" class="input input-sm" dir="ltr"></div>
                        <input type="hidden" name="parent_id" value="{{ $item->id }}">
                        <div><label class="label text-xs mb-1">آیکون</label><input name="icon" value="{{ $child->icon }}" class="input input-sm" dir="ltr"></div>
                        <div><label class="label text-xs mb-1">ترتیب</label><input name="sort_order" type="number" min="0" value="{{ $child->sort_order }}" class="input input-sm" dir="ltr"></div>
                        <div><label class="label text-xs mb-1">باز شدن در</label><select name="target" class="input input-sm"><option value="_self" @selected($child->target === '_self')>همین صفحه</option><option value="_blank" @selected($child->target === '_blank')>صفحه جدید</option></select></div>
                        <div class="flex items-center gap-3">
                            <label class="flex items-center gap-2 text-sm cursor-pointer"><input type="checkbox" name="is_visible" value="1" class="checkbox" @checked($child->is_visible)> نمایش</label>
                            <button class="btn btn-secondary btn-sm">ذخیره</button>
                        </div>
                    </form>
                </div>
            @endforeach

            <details class="ms-6 mt-3">
                <summary class="cursor-pointer text-xs text-primary2">+ افزودن زیرمنو برای «{{ $item->title }}»</summary>
                <form method="POST" action="{{ route('admin.menus.items.store', $menu) }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 items-end mt-3 rounded-xl border border-line p-4">
                    @csrf
                    <input type="hidden" name="parent_id" value="{{ $item->id }}">
                    <div><label class="label text-xs mb-1">عنوان *</label><input name="title" required class="input input-sm"></div>
                    <div><label class="label text-xs mb-1">مسیر داخلی</label><select name="route_name" class="input input-sm">@foreach($routeOptions as $rn => $rl)<option value="{{ $rn }}">{{ $rl }}</option>@endforeach</select></div>
                    <div><label class="label text-xs mb-1">یا آدرس دلخواه</label><input name="url" class="input input-sm" dir="ltr"></div>
                    <div><label class="label text-xs mb-1">ترتیب</label><input name="sort_order" type="number" min="0" value="0" class="input input-sm" dir="ltr"></div>
                    <div><label class="label text-xs mb-1">آیکون</label><input name="icon" class="input input-sm" dir="ltr"></div>
                    <input type="hidden" name="target" value="_self">
                    <label class="flex items-center gap-2 text-sm cursor-pointer"><input type="checkbox" name="is_visible" value="1" class="checkbox" checked> نمایش</label>
                    <div><button class="btn btn-secondary btn-sm">افزودن زیرمنو</button></div>
                </form>
            </details>
        </div>
    @endforeach

    <form method="POST" action="{{ route('admin.menus.items.store', $menu) }}" class="card p-5 md:p-6 space-y-4">
        @csrf
        <h2 class="font-bold text-lg border-b border-line pb-3">افزودن آیتم سطح اول</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 items-end">
            <div><label class="label text-xs mb-1" for="new_title">عنوان *</label><input id="new_title" name="title" required class="input input-sm"></div>
            <div><label class="label text-xs mb-1" for="new_route">مسیر داخلی</label><select id="new_route" name="route_name" class="input input-sm">@foreach($routeOptions as $rn => $rl)<option value="{{ $rn }}">{{ $rl }}</option>@endforeach</select></div>
            <div><label class="label text-xs mb-1" for="new_url">یا آدرس دلخواه</label><input id="new_url" name="url" class="input input-sm" dir="ltr"></div>
            <div><label class="label text-xs mb-1" for="new_sort">ترتیب نمایش</label><input id="new_sort" name="sort_order" type="number" min="0" value="{{ (int) $allItems->max('sort_order') + 1 }}" class="input input-sm" dir="ltr"></div>
            <div><label class="label text-xs mb-1" for="new_icon">آیکون</label><input id="new_icon" name="icon" class="input input-sm" dir="ltr"></div>
            <div><label class="label text-xs mb-1" for="new_parent">والد</label><select id="new_parent" name="parent_id" class="input input-sm"><option value="">— سطح اول —</option>@foreach($allItems->whereNull('parent_id') as $parent)<option value="{{ $parent->id }}">{{ $parent->title }}</option>@endforeach</select></div>
            <div><label class="label text-xs mb-1" for="new_target">باز شدن در</label><select id="new_target" name="target" class="input input-sm"><option value="_self">همین صفحه</option><option value="_blank">صفحه جدید</option></select></div>
            <div class="flex items-center gap-3">
                <label class="flex items-center gap-2 text-sm cursor-pointer"><input type="checkbox" name="is_visible" value="1" class="checkbox" checked> نمایش</label>
                <button class="btn btn-primary btn-sm">افزودن</button>
            </div>
        </div>
    </form>
@endsection
