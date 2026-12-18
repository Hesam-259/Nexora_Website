@extends('layouts.admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div><h1 class="text-2xl font-bold">نقش‌ها و دسترسی‌ها</h1><p class="text-sm text-muted mt-1">کنترل دسترسی مبتنی بر نقش (RBAC)</p></div>
        <a href="{{ route('admin.roles.create') }}" class="btn btn-primary btn-sm">+ افزودن نقش</a>
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>نقش</th><th>نامک</th><th>توضیح</th><th>کاربران</th><th>تعداد دسترسی</th><th>سیستمی</th><th></th></tr></thead>
                <tbody>
                    @forelse($roles as $role)
                        <tr>
                            <td class="font-bold">{{ $role->title }}</td>
                            <td class="text-xs" dir="ltr">{{ $role->name }}</td>
                            <td class="text-xs text-muted">{{ $role->description ?? '—' }}</td>
                            <td>{{ fa_num($role->users_count) }}</td>
                            <td>{{ fa_num($role->permissions_count) }}</td>
                            <td>{{ $role->is_system ? '✓' : '—' }}</td>
                            <td><a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-secondary btn-xs">ویرایش</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><p>نقشی تعریف نشده است.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
