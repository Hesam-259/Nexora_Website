@extends('layouts.admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div><h1 class="text-2xl font-bold">محصولات</h1><p class="text-sm text-muted mt-1">مدیریت کاتالوگ — {{ fa_num($products->total()) }} محصول</p></div>
        @if(auth()->user()->hasPermission('products.manage'))
            <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm">+ افزودن محصول</a>
        @endif
    </div>

    <form method="GET" class="card p-4 mb-5 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-48"><label class="label text-xs mb-1" for="q">جستجو</label><input id="q" name="q" value="{{ request('q') }}" placeholder="نام یا SKU" class="input input-sm"></div>
        <div><label class="label text-xs mb-1" for="status">وضعیت</label><select id="status" name="status" class="input input-sm"><option value="">همه</option>@foreach(['draft' => 'پیش‌نویس', 'published' => 'منتشرشده', 'archived' => 'بایگانی'] as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="label text-xs mb-1" for="type">نوع</label><select id="type" name="type" class="input input-sm"><option value="">همه</option>@foreach(config('nexora.product_types') as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach</select></div>
        <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="trashed" value="1" class="checkbox" @checked(request('trashed'))> نمایش محصولات بایگانی‌شده</label>
        <button class="btn btn-secondary btn-sm">فیلتر</button>
        <a href="{{ route('admin.products.index') }}" class="btn btn-ghost btn-sm">پاک کردن</a>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>محصول</th><th>SKU</th><th>نوع</th><th>قیمت</th><th>دسته</th><th>لایسنس</th><th>وضعیت</th><th>ویژه</th><th></th></tr></thead>
                <tbody>
                    @forelse($products as $product)
                        <tr>
                            <td><a href="{{ route('admin.products.edit', $product) }}" class="font-bold hover:text-primary2">{{ $product->name }}</a><p class="text-xs text-muted mt-0.5" dir="ltr">{{ $product->slug }}</p></td>
                            <td class="text-xs" dir="ltr">{{ $product->sku ?? '—' }}</td>
                            <td><span class="badge badge-muted">{{ $product->type_label }}</span></td>
                            <td class="whitespace-nowrap">{{ $product->price_label }}</td>
                            <td>{{ $product->category?->name ?? '—' }}</td>
                            <td>{{ fa_num($product->licenses_count) }}</td>
                            <td><span class="badge {{ $product->status === 'published' ? 'badge-success' : ($product->status === 'draft' ? 'badge-warning' : 'badge-muted') }}">{{ ['draft' => 'پیش‌نویس', 'published' => 'منتشرشده', 'archived' => 'بایگانی'][$product->status] ?? $product->status }}</span></td>
                            <td>{{ $product->is_featured ? '✓' : '—' }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-secondary btn-xs">ویرایش</a>
                                    @if(auth()->user()->hasPermission('products.manage'))
                                        @if($product->trashed())
                                            <form method="POST" action="{{ route('admin.products.restore', $product->id) }}">@csrf<button class="btn btn-secondary btn-xs">بازگردانی</button></form>
                                        @else
                                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('محصول بایگانی و حذف نرم شود؟ سوابق سفارش و لایسنس‌ها حفظ می‌شوند.')">@csrf @method('DELETE')<button class="btn btn-ghost btn-xs text-danger">حذف</button></form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><div class="empty-state"><p class="font-medium text-text">محصولی یافت نشد.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $products->links() }}</div>
@endsection
