@extends('layouts.auth')

@section('content')
    <p class="text-sm text-muted leading-7 mb-4">کد ۶ رقمی برنامه احراز هویت را وارد کنید. اگر به برنامه دسترسی ندارید، یکی از کدهای بازیابی خود را وارد کنید.</p>
    <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-4" novalidate>
        @csrf
        <div>
            <label for="code" class="label mb-1.5">کد تأیید دومرحله‌ای</label>
            <input id="code" type="text" name="code" value="" required autofocus autocomplete="one-time-code" inputmode="numeric" class="input" dir="ltr">
            @error('code')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn btn-primary w-full">تأیید و ورود <x-icon name="arrow-left" class="w-4 h-4" /></button>
    </form>
    <p class="mt-5 text-center text-sm text-muted"><a href="{{ route('login') }}" class="text-primary2 hover:underline">بازگشت به صفحه ورود</a></p>
@endsection
