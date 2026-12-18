@extends('layouts.customer')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <p class="text-sm text-muted">درخواست‌های خدمات حضوری شما — {{ fa_num($requests->total()) }} مورد</p>
        <a href="{{ route('service-requests.create') }}" class="btn btn-primary btn-sm">+ درخواست جدید</a>
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table table-responsive-stack">
                <thead><tr><th>کد رهگیری</th><th>محصول</th><th>سازمان</th><th>شهر</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
                <tbody>
                    @forelse($requests as $req)
                        <tr>
                            <td data-label="کد رهگیری"><bdi dir="ltr" class="font-bold">{{ $req->tracking_code }}</bdi></td>
                            <td data-label="محصول">{{ $req->product?->name ?? '—' }}</td>
                            <td data-label="سازمان">{{ $req->organization_name ?: $req->organization_type_label }}</td>
                            <td data-label="شهر">{{ $req->city }}</td>
                            <td data-label="وضعیت"><span class="badge badge-primary">{{ $req->status_label }}</span></td>
                            <td data-label="تاریخ">{{ jalali($req->created_at) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><p>هنوز درخواست خدمات حضوری ثبت نکرده‌اید.</p><a href="{{ route('service-requests.create') }}" class="btn btn-primary btn-sm mt-3">ثبت درخواست</a></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $requests->links() }}</div>
@endsection
