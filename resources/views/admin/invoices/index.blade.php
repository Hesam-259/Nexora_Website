@extends('layouts.admin')

@section('content')
    <div class="mb-6"><h1 class="text-2xl font-bold">فاکتورها</h1><p class="text-sm text-muted mt-1">{{ fa_num($invoices->total()) }} فاکتور</p></div>
    <form method="GET" class="card p-4 mb-5 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-48"><label class="label text-xs mb-1" for="q">جستجو</label><input id="q" name="q" value="{{ request('q') }}" placeholder="شماره فاکتور یا نام مشتری" class="input input-sm"></div>
        <div><label class="label text-xs mb-1" for="status">وضعیت</label><select id="status" name="status" class="input input-sm"><option value="">همه</option>@foreach(['issued' => 'صادرشده', 'paid' => 'تسویه‌شده', 'cancelled' => 'لغوشده'] as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
        <button class="btn btn-secondary btn-sm">فیلتر</button>
    </form>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>شماره فاکتور</th><th>سفارش</th><th>مشتری</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ صدور</th></tr></thead>
                <tbody>
                    @forelse($invoices as $invoice)
                        <tr>
                            <td class="font-bold" dir="ltr">{{ $invoice->invoice_number }}</td>
                            <td><a href="{{ route('admin.orders.show', $invoice->order) }}" class="text-primary2" dir="ltr">{{ $invoice->order?->order_number }}</a></td>
                            <td>{{ $invoice->user?->name }}<span class="block text-xs text-muted" dir="ltr">{{ $invoice->user?->email }}</span></td>
                            <td class="whitespace-nowrap">{{ toman($invoice->amount) }}</td>
                            <td><span class="badge {{ $invoice->status === 'paid' ? 'badge-success' : ($invoice->status === 'cancelled' ? 'badge-muted' : 'badge-warning') }}">{{ ['issued' => 'صادرشده', 'paid' => 'تسویه‌شده', 'cancelled' => 'لغوشده'][$invoice->status] ?? $invoice->status }}</span></td>
                            <td class="text-xs text-muted">{{ jalali($invoice->issued_at ?? $invoice->created_at) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><p>فاکتوری ثبت نشده است.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $invoices->links() }}</div>
@endsection
