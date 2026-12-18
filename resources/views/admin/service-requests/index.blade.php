@extends('layouts.admin')

@section('content')
    <div class="mb-6"><h1 class="text-2xl font-bold">درخواست‌های خدمات حضوری</h1><p class="text-sm text-muted mt-1">{{ fa_num($requests->total()) }} درخواست</p></div>
    <form method="GET" class="card p-4 mb-5 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-48"><label class="label text-xs mb-1" for="q">جستجو</label><input id="q" name="q" value="{{ request('q') }}" placeholder="نام، تلفن، کد رهگیری، سازمان" class="input input-sm"></div>
        <div><label class="label text-xs mb-1" for="status">وضعیت</label><select id="status" name="status" class="input input-sm"><option value="">همه</option>@foreach(config('nexora.service_request_statuses') as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
        <button class="btn btn-secondary btn-sm">فیلتر</button>
    </form>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>کد</th><th>متقاضی</th><th>سازمان / نوع</th><th>شهر</th><th>محصول</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
                <tbody>
                    @forelse($requests as $req)
                        <tr>
                            <td class="text-xs font-bold" dir="ltr">{{ $req->tracking_code }}</td>
                            <td><p class="font-bold">{{ $req->name }}</p><p class="text-xs text-muted" dir="ltr">{{ $req->phone }}</p></td>
                            <td><p>{{ $req->organization_name ?: '—' }}</p><p class="text-xs text-muted">{{ config('nexora.organization_types.'.$req->organization_type, $req->organization_type) }}</p></td>
                            <td>{{ $req->city }}</td>
                            <td class="text-xs">{{ $req->product?->name ?? '—' }}</td>
                            <td><span class="badge {{ in_array($req->status, ['completed', 'approved']) ? 'badge-success' : ($req->status === 'rejected' ? 'badge-muted' : 'badge-primary') }}">{{ $req->status_label }}</span></td>
                            <td class="text-xs text-muted whitespace-nowrap">{{ jalali($req->created_at) }}</td>
                            <td><a href="{{ route('admin.service-requests.show', $req) }}" class="btn btn-secondary btn-xs">مدیریت</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty-state"><p>درخواست خدمات حضوری ثبت نشده است.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $requests->links() }}</div>
@endsection
