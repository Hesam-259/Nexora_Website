@extends('layouts.auth')

@section('content')
    <p class="text-sm text-muted leading-7 mb-5">ایمیل حساب کاربری خود را وارد کنید تا پیوند تعیین رمز عبور جدید برای شما ارسال شود.</p>
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4" novalidate>
        @csrf
        <div>
            <label for="email" class="label mb-1.5">ایمیل</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="input" dir="ltr">
            @error('email')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn btn-primary w-full">ارسال پیوند بازیابی</button>
    </form>
    <p class="mt-5 text-center text-sm text-muted"><a href="{{ route('login') }}" class="text-primary2 font-bold hover:underline">بازگشت به ورود</a></p>
@endsection
