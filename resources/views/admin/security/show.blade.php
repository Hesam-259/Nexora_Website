@extends('layouts.admin')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold">امنیت حساب مدیر</h1>
        <p class="text-sm text-muted mt-1">تأیید دومرحله‌ای (TOTP) را برای حساب <bdi dir="ltr">{{ $user->email }}</bdi> مدیریت کنید.</p>
    </div>

    @if($recoveryCodes = session('two_factor_recovery_codes'))
        <div class="card p-5 mb-5 border border-warning">
            <h2 class="font-bold mb-2">کدهای بازیابی شما</h2>
            <p class="text-sm text-muted leading-7 mb-3">این کدها فقط یک بار نمایش داده می‌شوند. هر کدام را می‌توانید به‌جای کد ۶ رقمی یک بار استفاده کنید.</p>
            <ul class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-sm">
                @foreach($recoveryCodes as $code)
                    <li class="rounded-lg border border-line px-3 py-2 text-center" dir="ltr"><bdi>{{ $code }}</bdi></li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($user->two_factor_enabled)
        <div class="card p-5 mb-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-bold">وضعیت: فعال</h2>
                <span class="badge badge-success">فعال از {{ jalali($user->two_factor_confirmed_at) }}</span>
            </div>
            <p class="text-sm text-muted leading-7 mt-2">در هر ورود به پنل مدیریت، پس از رمز عبور، کد ۶ رقمی برنامه احراز هویت یا یک کد بازیابی خواسته می‌شود. کدهای بازیابی باقی‌مانده: {{ fa_num(count((array) ($user->two_factor_recovery_codes ?? []))) }}</p>
            <form method="POST" action="{{ route('admin.security.disable') }}" class="grid gap-3 sm:grid-cols-3 mt-4 items-end">
                @csrf
                <div><label class="label text-xs mb-1" for="password">رمز عبور</label><input id="password" type="password" name="password" required autocomplete="current-password" class="input input-sm" dir="ltr"></div>
                <div><label class="label text-xs mb-1" for="code">کد تأیید یا کد بازیابی</label><input id="code" name="code" required class="input input-sm" dir="ltr" autocomplete="off"></div>
                <div><button class="btn btn-secondary btn-sm" onclick="return confirm('تأیید دومرحله‌ای غیرفعال شود؟')">غیرفعال‌سازی</button></div>
            </form>
            @error('password')<p class="mt-2 text-xs text-danger">{{ $message }}</p>@enderror
            @error('code')<p class="mt-2 text-xs text-danger">{{ $message }}</p>@enderror
        </div>
    @elseif($user->two_factor_secret)
        <div class="card p-5 mb-5 space-y-4 text-sm">
            <h2 class="font-bold">ثبت کلید در برنامه احراز هویت</h2>
            <p class="text-muted leading-7">کلید محرمانه زیر را در برنامه‌های Google Authenticator، Authy، Microsoft Authenticator یا برنامه‌های سازگار با TOTP ثبت کنید. سپس کد ۶ رقمی نمایش‌داده‌شده را وارد کنید.</p>
            <div class="rounded-xl border border-line p-3" style="background: var(--surface-2);">
                <p class="text-xs text-muted mb-1">کلید محرمانه (Secret)</p>
                <p class="font-bold tracking-widest text-base break-all" dir="ltr"><bdi>{{ $user->two_factor_secret }}</bdi></p>
            </div>
            @if($otpauthUrl)
                <div>
                    <p class="text-xs text-muted mb-1">نشانی راه‌اندازی (otpauth)</p>
                    <p class="text-xs break-all" dir="ltr"><bdi>{{ $otpauthUrl }}</bdi></p>
                </div>
            @endif
            <form method="POST" action="{{ route('admin.security.confirm') }}" class="grid gap-3 sm:grid-cols-3 items-end">
                @csrf
                <div class="sm:col-span-2"><label class="label text-xs mb-1" for="code">کد ۶ رقمی</label><input id="code" name="code" required inputmode="numeric" autocomplete="one-time-code" class="input input-sm" dir="ltr"></div>
                <div><button class="btn btn-primary btn-sm">تأیید و فعال‌سازی</button></div>
            </form>
            @error('code')<p class="text-xs text-danger mt-2">{{ $message }}</p>@enderror
        </div>
    @else
        <div class="card p-5">
            <h2 class="font-bold mb-2">وضعیت: غیرفعال</h2>
            <p class="text-sm text-muted leading-7 mb-4">برای افزایش امنیت پنل مدیریت، تأیید دومرحله‌ای مبتنی بر TOTP را فعال کنید. برای فعال‌سازی به یک برنامه احراز هویت نیاز دارید.</p>
            <form method="POST" action="{{ route('admin.security.start') }}">
                @csrf
                <button class="btn btn-primary btn-sm">شروع فعال‌سازی</button>
            </form>
        </div>
    @endif
@endsection
