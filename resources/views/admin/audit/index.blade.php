@extends('layouts.admin')

@section('content')
    <div class="mb-6"><h1 class="text-2xl font-bold">گزارش فعالیت‌ها</h1><p class="text-sm text-muted mt-1">تمام اقدامات مدیریتی ثبت‌شده — {{ fa_num($logs->total()) }} مورد</p></div>
    <form method="GET" class="card p-4 mb-5 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-48"><label class="label text-xs mb-1" for="q">جستجو</label><input id="q" name="q" value="{{ request('q') }}" placeholder="اقدام یا توضیح" class="input input-sm"></div>
        <div><label class="label text-xs mb-1" for="user_id">کاربر</label><select id="user_id" name="user_id" class="input input-sm"><option value="">همه</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>{{ $u->name }}</option>@endforeach</select></div>
        <button class="btn btn-secondary btn-sm">فیلتر</button>
        <a href="{{ route('admin.audit.index') }}" class="btn btn-ghost btn-sm">پاک کردن</a>
    </form>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>#</th><th>کاربر</th><th>اقدام</th><th>توضیح</th><th>موجودیت</th><th>IP</th><th>زمان</th></tr></thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="text-xs text-muted">{{ fa_num($log->id) }}</td>
                            <td class="text-xs font-medium">{{ $log->user?->name ?? 'سیستم' }}</td>
                            <td><span class="badge badge-muted font-mono text-[10px]" dir="ltr">{{ $log->action }}</span></td>
                            <td class="text-sm">{{ $log->description ?: '—' }}</td>
                            <td class="text-xs text-muted" dir="ltr">{{ $log->auditable_type ? class_basename($log->auditable_type).' #'.$log->auditable_id : '—' }}</td>
                            <td class="text-xs text-muted" dir="ltr">{{ $log->ip_address ?: '—' }}</td>
                            <td class="text-xs text-muted whitespace-nowrap">{{ jalali_datetime($log->created_at) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><p>فعالیتی ثبت نشده است.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
