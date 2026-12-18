@extends('layouts.customer')

@section('content')
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table table-responsive-stack">
                <thead><tr><th>محصول</th><th>طرح</th><th>شروع</th><th>پایان</th><th>مبلغ</th><th>وضعیت</th></tr></thead>
                <tbody>
                    @forelse($subscriptions as $sub)
                        <tr>
                            <td data-label="محصول">{{ $sub->product?->name }}</td>
                            <td data-label="طرح">{{ $sub->plan?->name ?? '—' }} @if($sub->billing_interval)({{ config('nexora.billing_intervals.'.$sub->billing_interval.'.title') }})@endif</td>
                            <td data-label="شروع">{{ jalali($sub->starts_at) }}</td>
                            <td data-label="پایان">{{ jalali($sub->ends_at) }}</td>
                            <td data-label="مبلغ">{{ toman($sub->price) }}</td>
                            <td data-label="وضعیت"><span class="badge {{ $sub->status_label === 'فعال' ? 'badge-success' : ($sub->status === 'pending' ? 'badge-warning' : 'badge-muted') }}">{{ $sub->status_label }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><p>هنوز اشتراکی ندارید.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $subscriptions->links() }}</div>
    <p class="mt-4 text-xs text-muted">برای تمدید یا تغییر اشتراک، از طریق پشتیبانی تیکت ثبت کنید.</p>
@endsection
