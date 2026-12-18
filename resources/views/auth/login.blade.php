@extends('layouts.auth')

@section('content')
    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4" novalidate>
        @csrf
        <div>
            <label for="email" class="label mb-1.5">ایمیل</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="input" dir="ltr" placeholder="you@example.com">
            @error('email')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="label mb-1.5">رمز عبور</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" class="input" dir="ltr">
            @error('password')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>
        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="remember" value="1" class="checkbox"> <span class="text-muted">مرا به خاطر بسپار</span></label>
            <a href="{{ route('password.request') }}" class="text-primary2 hover:underline text-xs">فراموشی رمز عبور؟</a>
        </div>
        <button type="submit" class="btn btn-primary w-full">ورود به حساب <x-icon name="arrow-left" class="w-4 h-4" /></button>
    </form>
    <p class="mt-5 text-center text-sm text-muted">حساب کاربری ندارید؟ <a href="{{ route('register') }}" class="text-primary2 font-bold hover:underline">ثبت‌نام کنید</a></p>
@endsection
