@extends('layouts.admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div><h1 class="text-2xl font-bold">کاربران</h1><p class="text-sm text-muted mt-1">{{ fa_num($users->total()) }} کاربر</p></div>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">+ افزودن کاربر</a>
    </div>
    <form method="GET" class="card p-4 mb-5 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-48"><label class="label text-xs mb-1" for="q">جستجو</label><input id="q" name="q" value="{{ request('q') }}" placeholder="نام، ایمیل، تلفن" class="input input-sm"></div>
        <div><label class="label text-xs mb-1" for="status">وضعیت</label><select id="status" name="status" class="input input-sm"><option value="">همه</option><option value="active" @selected(request('status') === 'active')>فعال</option><option value="suspended" @selected(request('status') === 'suspended')>معلق</option></select></div>
        <button class="btn btn-secondary btn-sm">فیلتر</button>
    </form>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>کاربر</th><th>نقش‌ها</th><th>سفارش‌ها</th><th>وضعیت</th><th>عضویت</th><th></th></tr></thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td><p class="font-bold">{{ $user->name }}</p><p class="text-xs text-muted mt-0.5" dir="ltr">{{ $user->email }} @if($user->phone) — {{ $user->phone }}@endif</p></td>
                            <td>@forelse($user->roles as $role)<span class="badge badge-primary">{{ $role->title }}</span> @empty <span class="badge badge-muted">بدون نقش (مشتری)</span> @endforelse</td>
                            <td>{{ fa_num($user->orders_count) }}</td>
                            <td><span class="badge {{ $user->status === 'active' ? 'badge-success' : 'badge-danger' }}">{{ $user->status === 'active' ? 'فعال' : 'معلق' }}</span></td>
                            <td class="text-xs text-muted">{{ jalali($user->created_at) }}</td>
                            <td><a href="{{ route('admin.users.edit', $user) }}" class="btn btn-secondary btn-xs">ویرایش</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><p>کاربری یافت نشد.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
@endsection
