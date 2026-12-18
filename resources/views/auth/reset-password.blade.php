@extends('layouts.auth')

@section('content')
    <form method="POST" action="{{ route('password.store') }}" class="space-y-4" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="email" class="label mb-1.5">ایمیل</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required class="input" dir="ltr" autocomplete="email">
            @error('email')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="label mb-1.5">رمز عبور جدید</label>
            <input id="password" type="password" name="password" required class="input" dir="ltr" autocomplete="new-password" minlength="8">
            @error('password')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="label mb-1.5">تکرار رمز عبور جدید</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required class="input" dir="ltr" autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-primary w-full">تغییر رمز عبور</button>
    </form>
@endsection
