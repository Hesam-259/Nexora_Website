@extends('layouts.admin')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold">کلیدهای API</h1>
        <p class="text-sm text-muted mt-1">توکن‌های ماشینی برای API نسخه ۱. مقدار کامل توکن فقط یک بار پس از ساخت نمایش داده می‌شود و در پایگاه داده به‌صورت هش ذخیره می‌شود.</p>
    </div>

    @if(session('new_api_token'))
        <div class="alert alert-warning mb-5 text-sm break-all" dir="ltr">
            <p class="font-bold mb-1">New API token (copy it now, it will not be shown again):</p>
            <code>{{ session('new_api_token') }}</code>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.api-tokens.store') }}" class="card p-5 md:p-6 space-y-4 mb-6">
        @csrf
        <h2 class="font-bold text-lg border-b border-line pb-3">ایجاد کلید API</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label text-xs mb-1" for="name">نام *</label><input id="name" name="name" value="{{ old('name') }}" required class="input input-sm">@error('name')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
            <div><label class="label text-xs mb-1" for="user_id">کاربر مالک *</label><select id="user_id" name="user_id" required class="input input-sm">@foreach($users as $u)<option value="{{ $u->id }}" @selected((int) old('user_id') === $u->id)>{{ $u->name }} — {{ $u->email }}</option>@endforeach</select></div>
            <div><label class="label text-xs mb-1" for="expires_at">انقضا (اختیاری)</label><input id="expires_at" name="expires_at" type="date" value="{{ old('expires_at') }}" class="input input-sm" dir="ltr">@error('expires_at')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
        </div>
        <div>
            <p class="label text-xs mb-2">دسترسی‌ها *</p>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach($abilities as $ability => $label)
                    <label class="flex items-center gap-2 rounded-lg border border-line px-3 py-2 text-sm"><input type="checkbox" name="abilities[]" value="{{ $ability }}" class="checkbox" @checked(in_array($ability, old('abilities', [])))><span><span class="font-bold">{{ $label }}</span><span class="block text-xs text-muted" dir="ltr">{{ $ability }}</span></span></label>
                @endforeach
            </div>
            @error('abilities')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-primary btn-sm">ایجاد کلید</button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>نام</th><th>کاربر</th><th>دسترسی‌ها</th><th>آخرین استفاده</th><th>انقضا</th><th>وضعیت</th><th></th></tr></thead>
                <tbody>
                    @forelse($tokens as $token)
                        <tr>
                            <td class="font-bold">{{ $token->name }}</td>
                            <td class="text-xs">{{ $token->user?->name }} <span class="text-muted" dir="ltr">{{ $token->user?->email }}</span></td>
                            <td class="text-xs" dir="ltr">{{ implode(', ', $token->abilities ?? []) }}</td>
                            <td class="text-xs text-muted">{{ $token->last_used_at ? jalali_datetime($token->last_used_at) : '—' }}</td>
                            <td class="text-xs text-muted">{{ $token->expires_at ? jalali($token->expires_at) : '—' }}</td>
                            <td><span class="badge {{ $token->isUsable() ? 'badge-success' : 'badge-danger' }}">{{ $token->revoked_at ? 'لغوشده' : ($token->isUsable() ? 'فعال' : 'غیرفعال/منقضی') }}</span></td>
                            <td>@if(! $token->revoked_at)<form method="POST" action="{{ route('admin.api-tokens.revoke', $token) }}" onsubmit="return confirm('این کلید لغو شود؟')">@csrf<button class="btn btn-ghost btn-xs text-danger">لغو</button></form>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><p>کلید API ثبت نشده است.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $tokens->links() }}</div>
@endsection
