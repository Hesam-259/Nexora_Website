<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\TotpService;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SecurityController extends Controller
{
    public function show(Request $request, TotpService $totp)
    {
        $user = $request->user();
        $otpauthUrl = null;
        if (! $user->two_factor_enabled && ! empty($user->two_factor_secret)) {
            $otpauthUrl = $totp->otpauthUrl((string) $user->two_factor_secret, (string) $user->email);
        }

        return view('admin.security.show', [
            'user' => $user,
            'otpauthUrl' => $otpauthUrl,
            'title' => 'امنیت حساب مدیر',
        ]);
    }

    public function start(Request $request, TotpService $totp)
    {
        $user = $request->user();
        if ($user->two_factor_enabled) {
            return back()->with('error', 'تأیید دومرحله‌ای از قبل فعال است.');
        }
        $user->forceFill([
            'two_factor_secret' => $totp->generateSecret(),
            'two_factor_enabled' => false,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_last_timestep' => null,
        ])->save();
        AuditLogger::log('security.2fa.start', 'شروع فعال‌سازی تأیید دومرحله‌ای', $user);

        return back()->with('success', 'کلید محرمانه ایجاد شد. آن را در برنامه احراز هویت ثبت کنید و کد ۶ رقمی را تأیید کنید.');
    }

    public function confirm(Request $request, TotpService $totp, TwoFactorService $twoFactor)
    {
        $user = $request->user();
        if ($user->two_factor_enabled || empty($user->two_factor_secret)) {
            return back()->with('error', 'ابتدا فرایند فعال‌سازی را شروع کنید.');
        }
        $data = $request->validate(['code' => ['required', 'string', 'max:20']], [], ['code' => 'کد ۶ رقمی']);
        $timestep = $totp->verify((string) $user->two_factor_secret, $data['code']);
        if ($timestep === null) {
            AuditLogger::log('security.2fa.confirm_failed', 'کد تأیید نامعتبر در فعال‌سازی تأیید دومرحله‌ای', $user);

            return back()->withErrors(['code' => 'کد واردشده معتبر نیست. ساعت دستگاه را بررسی کنید و دوباره تلاش کنید.']);
        }
        if (! $twoFactor->consumeTotp($user, $timestep)) {
            return back()->withErrors(['code' => 'این کد قبلاً استفاده شده است. کد جدید را وارد کنید.']);
        }

        $plainCodes = $totp->generateRecoveryCodes();
        $user->forceFill([
            'two_factor_enabled' => true,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $totp->hashRecoveryCodes($plainCodes),
        ])->save();
        AuditLogger::log('security.2fa.enable', 'فعال‌سازی تأیید دومرحله‌ای', $user);
        $request->session()->flash('two_factor_recovery_codes', $plainCodes);

        return redirect()->route('admin.security.show')->with('success', 'تأیید دومرحله‌ای فعال شد. کدهای بازیابی را در جای امن نگه دارید؛ این کدها فقط یک بار نمایش داده می‌شوند.');
    }

    public function disable(Request $request, TotpService $totp, TwoFactorService $twoFactor)
    {
        $user = $request->user();
        $data = $request->validate([
            'password' => ['required', 'current_password'],
            'code' => ['required', 'string', 'max:50'],
        ], [], ['password' => 'رمز عبور', 'code' => 'کد تأیید']);
        if (! Hash::check($data['password'], $user->password)) {
            AuditLogger::log('security.2fa.disable_failed', 'تلاش ناموفق برای غیرفعال‌سازی تأیید دومرحله‌ای', $user);

            return back()->withErrors(['password' => 'رمز عبور نادرست است.']);
        }
        $valid = false;
        $timestep = $totp->verify((string) $user->two_factor_secret, $data['code']);
        if ($timestep !== null) {
            // Consume the TOTP timestep atomically so the same code cannot be replayed
            // to disable 2FA a second time within its validity window.
            $valid = $twoFactor->consumeTotp($user, $timestep);
            if (! $valid) {
                AuditLogger::log('security.2fa.disable_failed', 'استفاده مجدد از کد تأیید برای غیرفعال‌سازی', $user);

                return back()->withErrors(['code' => 'این کد قبلاً استفاده شده است. کد جدید را وارد کنید.']);
            }
        } elseif ($twoFactor->consumeRecoveryCode($user, $data['code'])) {
            $valid = true;
        }
        if (! $valid) {
            AuditLogger::log('security.2fa.disable_failed', 'کد نامعتبر برای غیرفعال‌سازی تأیید دومرحله‌ای', $user);

            return back()->withErrors(['code' => 'کد تأیید یا کد بازیابی نامعتبر است.']);
        }
        $user->forceFill([
            'two_factor_enabled' => false,
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_last_timestep' => null,
        ])->save();
        AuditLogger::log('security.2fa.disable', 'غیرفعال‌سازی تأیید دومرحله‌ای', $user);

        return back()->with('success', 'تأیید دومرحله‌ای غیرفعال شد.');
    }
}
