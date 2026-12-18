@extends('layouts.auth')

@section('content')
    <form method="POST" action="{{ route('register.store') }}" class="space-y-4" novalidate>
        @csrf
        <div>
            <label for="name" class="label mb-1.5">نام و نام خانوادگی</label>
            <input id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" class="input">
            @error('name')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="email" class="label mb-1.5">ایمیل</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="input" dir="ltr" placeholder="you@example.com">
            @error('email')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="phone" class="label mb-1.5">شماره تماس (اختیاری)</label>
            <input id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel" class="input" dir="ltr" inputmode="tel">
            @error('phone')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="label mb-1.5">رمز عبور</label>
                <input id="password" type="password" name="password" required autocomplete="new-password" class="input" dir="ltr" minlength="8">
                @error('password')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="label mb-1.5">تکرار رمز عبور</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="input" dir="ltr">
            </div>
        </div>
        <p class="text-xs text-muted">رمز عبور باید حداقل ۸ کاراکتر باشد.</p>
        <button type="submit" class="btn btn-primary w-full">ساخت حساب کاربری <x-icon name="arrow-left" class="w-4 h-4" /></button>
        <p class="text-xs text-muted leading-6">با ثبت‌نام، <a href="{{ route('pages.show', 'terms') }}" class="text-primary2 underline">قوانین و شرایط</a> و <a href="{{ route('pages.show', 'privacy') }}" class="text-primary2 underline">حریم خصوصی</a> را می‌پذیرید.</p>
    </form>
    <p class="mt-5 text-center text-sm text-muted">قبلاً ثبت‌نام کرده‌اید؟ <a href="{{ route('login') }}" class="text-primary2 font-bold hover:underline">وارد شوید</a></p>
@endsection
