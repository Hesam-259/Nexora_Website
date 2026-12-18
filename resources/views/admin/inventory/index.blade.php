@extends('layouts.admin')

@section('content')
    <div class="mb-6"><h1 class="text-2xl font-bold">انبار و موجودی</h1><p class="text-sm text-muted mt-1">مدیریت موجودی محصولات سخت‌افزاری، ترکیبی و محصولاتی که پیگیری موجودی آن‌ها فعال است.</p></div>

    <div class="grid gap-5 xl:grid-cols-[1fr_360px] items-start">
        <div class="space-y-4">
            @forelse($products as $product)
                <div class="card p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-bold">{{ $product->name }}</h2>
                            <p class="text-xs text-muted mt-1">{{ $product->type_label }} — SKU: <bdi dir="ltr">{{ $product->sku ?? '—' }}</bdi> — {{ $product->track_stock ? 'پیگیری فعال' : 'بدون پیگیری موجودی' }}</p>
                        </div>
                        <div class="text-end">
                            @if($product->track_stock)
                                <p class="text-2xl font-extrabold {{ $product->stock_quantity !== null && $product->stock_quantity <= $product->low_stock_threshold ? 'text-warning' : '' }}">{{ fa_num($product->stock_quantity ?? 0) }}</p>
                                <p class="text-xs text-muted">موجودی کل @if($product->stock_quantity !== null && $product->stock_quantity <= $product->low_stock_threshold) — هشدار موجودی کم @endif</p>
                            @else
                                <span class="badge badge-muted">پیگیری غیرفعال</span>
                            @endif
                        </div>
                    </div>
                    @if(auth()->user()->hasPermission('inventory.manage'))
                        <form method="POST" action="{{ route('admin.inventory.adjust', $product) }}" class="grid gap-3 sm:grid-cols-5 items-end mt-4 pt-4 border-t border-line">
                            @csrf
                            <div><label class="label text-xs mb-1">نوع</label><select name="type" class="input input-sm"><option value="in">ورود</option><option value="out">خروج</option><option value="adjustment">اصلاح به مقدار</option></select></div>
                            <div><label class="label text-xs mb-1">تعداد</label><input type="number" name="quantity" min="1" required class="input input-sm" dir="ltr"></div>
                            @if($product->variants->isNotEmpty())
                                <div><label class="label text-xs mb-1">تنوع</label><select name="variant_id" class="input input-sm"><option value="">کل محصول</option>@foreach($product->variants as $v)<option value="{{ $v->id }}">{{ $v->name }} ({{ fa_num($v->stock_quantity) }})</option>@endforeach</select></div>
                            @endif
                            <div class="{{ $product->variants->isNotEmpty() ? 'sm:col-span-1' : 'sm:col-span-2' }}"><label class="label text-xs mb-1">دلیل</label><input name="reason" required class="input input-sm" placeholder="خرید، شمارش انبار، ..."></div>
                            <div class="{{ $product->variants->isNotEmpty() ? 'sm:col-span-1' : 'sm:col-span-2' }}"><button class="btn btn-secondary btn-sm w-full">ثبت تراکنش</button></div>
                        </form>
                    @endif
                </div>
            @empty
                <div class="card empty-state"><p>محصولی برای مدیریت موجودی وجود ندارد.</p></div>
            @endforelse
            <div>{{ $products->links() }}</div>
        </div>

        <aside class="card p-5 xl:sticky xl:top-24">
            <h2 class="font-bold mb-4">آخرین تراکنش‌های انبار</h2>
            @forelse($movements as $m)
                <div class="py-2.5 border-b border-line last:border-0 text-xs">
                    <p class="text-sm font-medium">{{ $m->product?->name }} <span class="badge {{ $m->quantity >= 0 ? 'badge-success' : 'badge-danger' }}">{{ $m->quantity >= 0 ? '+' : '' }}{{ fa_num($m->quantity) }}</span></p>
                    <p class="text-muted mt-0.5">{{ ['in' => 'ورود', 'out' => 'خروج', 'adjustment' => 'اصلاح'][$m->type] ?? $m->type }} — {{ $m->reason }} — {{ $m->user?->name }} — {{ jalali_datetime($m->created_at) }}</p>
                </div>
            @empty
                <p class="text-sm text-muted">تراکنشی ثبت نشده است.</p>
            @endforelse
        </aside>
    </div>
@endsection
