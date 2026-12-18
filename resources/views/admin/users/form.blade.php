@extends('layouts.admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="text-2xl font-bold">{{ $user ? 'ویرایش کاربر: '.$user->name : 'افزودن کاربر' }}</h1>
        <a href="{{ route('admin.users.index') }}" class="btn btn-ghost btn-sm">→ بازگشت به کاربران</a>
    </div>
    <form method="POST" action="{{ $user ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card p-6 md:p-8 space-y-5 max-w-3xl">
        @csrf
        @if($user) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label mb-1.5" for="name">نام و نام خانوادگی <span class="text-danger">*</span></label><input id="name" name="name" value="{{ old('name', $user?->name) }}" required class="input">@error('name')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
            <div><label class="label mb-1.5" for="email">ایمیل <span class="text-danger">*</span></label><input id="email" type="email" name="email" value="{{ old('email', $user?->email) }}" required class="input" dir="ltr">@error('email')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
            <div><label class="label mb-1.5" for="phone">شماره تماس</label><input id="phone" name="phone" value="{{ old('phone', $user?->phone) }}" class="input" dir="ltr">@error('phone')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
            <div><label class="label mb-1.5" for="password">{{ $user ? 'رمز عبور جدید (اختیاری)' : 'رمز عبور *' }}</label><input id="password" type="password" name="password" class="input" dir="ltr" autocomplete="new-password" @if(! $user) required @endif>@error('password')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
        </div>
        <div>
            <p class="label mb-2">نقش‌ها</p>
            <div class="grid gap-2 sm:grid-cols-2">
                @php $selected = old('roles', $user ? $user->roles->pluck('id')->all() : []); @endphp
                @foreach($roles as $role)
                    <label class="flex items-start gap-2 rounded-lg border border-line px-3 py-2.5 text-sm cursor-pointer has-[:checked]:border-primary">
                        <input type="checkbox" name="roles[]" value="{{ $role->id }}" class="checkbox mt-0.5" @checked(in_array($role->id, $selected))>
                        <span><span class="font-bold block">{{ $role->title }}</span><span class="text-xs text-muted">{{ $role->description ?? $role->name }}</span></span>
                    </label>
                @endforeach
            </div>
            @error('roles')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
            <p class="text-xs text-muted mt-2">کاربر بدون نقش، فقط به پنل کاربری خودش دسترسی دارد. برای دسترسی به پنل مدیریت حداقل یک نقش تعیین کنید.</p>
        </div>
        <div><label class="label mb-1.5" for="status">وضعیت حساب</label><select id="status" name="status" class="input"><option value="active" @selected(old('status', $user?->status ?? 'active') === 'active')>فعال</option><option value="suspended" @selected(old('status', $user?->status) === 'suspended')>معلق</option></select>@error('status')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
        <div class="flex gap-3"><button class="btn btn-primary">{{ $user ? 'ذخیره تغییرات' : 'ایجاد کاربر' }}</button><a href="{{ route('admin.users.index') }}" class="btn btn-ghost">انصراف</a></div>
    </form>
@endsection
