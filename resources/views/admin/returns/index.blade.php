@extends('layouts.admin')

@section('content')
    <div class="mb-6"><h1 class="text-2xl font-bold">بازگشت کالا و گارانتی</h1><p class="text-sm text-muted mt-1">{{ fa_num($returns->total()) }} درخواست</p></div>
    <form method="GET" class="card p-4 mb-5 flex flex-wrap items-end gap-3">
        <div><label class="label text-xs mb-1" for="status">وضعیت</label><select id="status" name="status" class="input input-sm"><option value="">همه</option>@foreach(['requested' => 'ثبت‌شده', 'approved' => 'تأییدشده', 'rejected' => 'ردشده', 'received' => 'دریافت‌شده', 'refund_awaiting' => 'در انتظار بازپرداخت', 'refunded' => 'بازپرداخت‌شده'] as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
        <button class="btn btn-secondary btn-sm">فیلتر</button>
    </form>
    <div class="space-y-4">
        @forelse($returns as $ret)
            <div class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-bold">سفارش <a href="{{ route('admin.orders.show', $ret->order) }}" class="text-primary2" dir="ltr">{{ $ret->order?->order_number }}</a> — {{ $ret->user?->name }}</p>
                        <p class="text-sm text-muted mt-2 leading-7">{{ $ret->reason }}</p>
                        <p class="text-xs text-muted mt-1">{{ jalali_datetime($ret->created_at) }}</p>
                    </div>
                    <span class="badge badge-primary">{{ ['requested' => 'ثبت‌شده', 'approved' => 'تأییدشده', 'rejected' => 'ردشده', 'received' => 'دریافت‌شده', 'refund_awaiting' => 'در انتظار بازپرداخت', 'refunded' => 'بازپرداخت‌شده'][$ret->status] ?? $ret->status }}</span>
                </div>
                @if(auth()->user()->hasPermission('orders.manage') && $ret->order && $ret->status !== 'refunded')
                    <form method="POST" action="{{ route('admin.returns.update', $ret) }}" class="mt-4 pt-4 border-t border-line space-y-4" data-refund-form>
                        @csrf @method('PUT')
                        @include('admin.orders._refund_items', ['order' => $ret->order])
                        <p class="text-xs text-muted">جمع مبلغ اقلام انتخاب‌شده: <span class="font-bold" data-refund-total-display>۰</span> تومان</p>
                        <div class="grid gap-4 sm:grid-cols-4 items-end">
                            <div><label class="label text-xs mb-1">وضعیت</label><select name="status" class="input input-sm">@foreach(['requested' => 'ثبت‌شده', 'approved' => 'تأییدشده', 'rejected' => 'ردشده', 'received' => 'دریافت‌شده', 'refund_awaiting' => 'در انتظار بازپرداخت', 'refunded' => 'بازپرداخت‌شده'] as $k => $v)<option value="{{ $k }}" @selected($ret->status === $k)>{{ $v }}</option>@endforeach</select></div>
                            <div><label class="label text-xs mb-1">مبلغ بازپرداخت (تومان)</label><input type="number" name="refund_amount" min="0" value="{{ $ret->refund_amount }}" class="input input-sm" dir="ltr"></div>
                            <div><label class="label text-xs mb-1">شماره مرجع بازپرداخت</label><input name="refund_reference" class="input input-sm" dir="ltr" placeholder="برای وضعیت بازپرداخت الزامی"></div>
                            <div><label class="label text-xs mb-1">یادداشت مدیر</label><input name="admin_note" value="{{ $ret->admin_note }}" class="input input-sm"></div>
                            <div class="sm:col-span-4"><label class="flex items-center gap-2 text-xs"><input type="checkbox" name="restock" value="1" class="checkbox"> کالای فیزیکی مرجوعی سالم است و پس از «دریافت‌شده» به موجودی اضافه شود</label></div>
                            <div class="sm:col-span-4"><button class="btn btn-primary btn-sm">ذخیره</button></div>
                        </div>
                    </form>
                @endif
            </div>
        @empty
            <div class="card empty-state"><p>درخواست بازگشت کالایی ثبت نشده است.</p></div>
        @endforelse
    </div>
    <div class="mt-4">{{ $returns->links() }}</div>
@endsection
