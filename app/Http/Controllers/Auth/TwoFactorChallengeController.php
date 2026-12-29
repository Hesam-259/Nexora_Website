<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CartService;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TwoFactorChallengeController extends Controller
{
    public function show(Request $request)
    {
        if (! $request->session()->has('two_factor_pending_user_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge', ['title' => 'تأیید دومرحله‌ای']);
    }

    public function verify(Request $request, TotpService $totp, CartService $cart)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:50']], [], ['code' => 'کد تأیید']);
        $userId = $request->session()->get('two_factor_pending_user_id');
        $remember = (bool) $request->session()->get('two_factor_pending_remember', false);
        $user = $userId ? User::find($userId) : null;
        if (! $user || $user->status !== 'active' || ! $user->two_factor_enabled || empty($user->two_factor_secret)) {
            $request->session()->forget(['two_factor_pending_user_id', 'two_factor_pending_remember']);

            return redirect()->route('login')->withErrors(['email' => 'نشست ورود منقضی شده است. لطفاً دوباره وارد شوید.']);
        }

        $login = false;
        $deviceConfirmed = false;
        $timestep = $totp->verify((string) $user->two_factor_secret, $data['code']);
        if ($timestep !== null) {
            // Replay protection: a TOTP code can be used only once.
            if ($timestep <= (int) ($user->two_factor_last_timestep ?? 0)) {
                return back()->withErrors(['code' => 'این کد قبلاً استفاده شده است. کد جدید را وارد کنید.']);
            }
            $login = true;
        } else {
            $hash = $totp->hashRecoveryCode($data['code']);
            $codes = is_array($user->two_factor_recovery_codes) ? $user->two_factor_recovery_codes : [];
            foreach ($codes as $index => $stored) {
                if (is_string($stored) && hash_equals($stored, $hash)) {
                    unset($codes[$index]);
                    $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                    $login = true;
                    break;
                }
            }
        }

        if (! $login) {
            return back()->withErrors(['code' => 'کد تأیید دومرحله‌ای نامعتبر است.']);
        }

        if ($timestep !== null) {
            $user->forceFill(['two_factor_last_timestep' => $timestep, 'last_login_at' => now()])->save();
        } else {
            $user->forceFill(['last_login_at' => now()])->save();
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->forget(['two_factor_pending_user_id', 'two_factor_pending_remember']);
        $cart->mergeOnLogin($user->id);

        return redirect()->intended(route('dashboard.index'));
    }
}
