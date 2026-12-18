@extends('layouts.customer')

@section('content')
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table table-responsive-stack">
                <thead><tr><th>شماره فاکتور</th><th>سفارش</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ صدور</th></tr></thead>
                <tbody>
                    @forelse($invoices as $invoice)
                        <tr>
                            <td data-label="شماره فاکتور"><bdi dir="ltr" class="font-bold">{{ $invoice->invoice_number }}</bdi></td>
                            <td data-label="سفارش"><a href="{{ route('dashboard.orders.show', $invoice->order) }}" class="text-primary2 hover:underline" dir="ltr">{{ $invoice->order?->order_number }}</a></td>
                            <td data-label="مبلغ">{{ toman($invoice->amount) }}</td>
                            <td data-label="وضعیت"><span class="badge {{ $invoice->status === 'paid' ? 'badge-success' : 'badge-warning' }}">{{ ['issued' => 'صادرشده', 'paid' => 'تسویه‌شده', 'cancelled' => 'لغوشده'][$invoice->status] ?? $invoice->status }}</span></td>
                            <td data-label="تاریخ صدور">{{ jalali($invoice->issued_at ?? $invoice->created_at) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty-state"><p>هنوز فاکتوری صادر نشده است.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $invoices->links() }}</div>
@endsection
