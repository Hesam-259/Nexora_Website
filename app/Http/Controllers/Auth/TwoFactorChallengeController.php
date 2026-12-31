<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CartService;
use App\Services\TotpService;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TwoFactorChallengeController extends Controller
{
    private const SESSION_KEYS = [
        'two_factor_pending_user_id',
        'two_factor_pending_remember',
        'two_factor_pending_at',
    ];

    public function show(Request $request)
    {
        if (! $this->hasValidPendingChallenge($request)) {
            $this->clearPendingChallenge($request);

            return redirect()->route('login')->with('error', 'نشست ورود منقضی شده است. لطفاً دوباره وارد شوید.');
        }

        return view('auth.two-factor-challenge', ['title' => 'تأیید دومرحله‌ای']);
    }

    public function verify(Request $request, TotpService $totp, TwoFactorService $twoFactor, CartService $cart)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:50']], [], ['code' => 'کد تأیید']);

        if (! $this->hasValidPendingChallenge($request)) {
            $this->clearPendingChallenge($request);

            return redirect()->route('login')->withErrors(['email' => 'نشست ورود منقضی شده است. لطفاً دوباره وارد شوید.']);
        }

        $userId = (int) $request->session()->get('two_factor_pending_user_id');
        $remember = (bool) $request->session()->get('two_factor_pending_remember', false);
        $user = User::find($userId);
        if (! $user || $user->status !== 'active' || ! $user->two_factor_enabled || empty($user->two_factor_secret)) {
            $this->clearPendingChallenge($request);

            return redirect()->route('login')->withErrors(['email' => 'نشست ورود منقضی شده است. لطفاً دوباره وارد شوید.']);
        }

        $login = false;
        $timestep = $totp->verify((string) $user->two_factor_secret, $data['code']);
        if ($timestep !== null) {
            // Atomic one-time use: two concurrent requests cannot accept the same timestep.
            if (! $twoFactor->consumeTotp($user, $timestep)) {
                return back()->withErrors(['code' => 'این کد قبلاً استفاده شده است. کد جدید را وارد کنید.']);
            }
            $login = true;
        } elseif ($twoFactor->consumeRecoveryCode($user, $data['code'])) {
            $login = true;
        }

        if (! $login) {
            return back()->withErrors(['code' => 'کد تأیید دومرحله‌ای نامعتبر است.']);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $this->clearPendingChallenge($request);
        $cart->mergeOnLogin($user->id);

        return redirect()->intended(route('dashboard.index'));
    }

    private function hasValidPendingChallenge(Request $request): bool
    {
        $userId = $request->session()->get('two_factor_pending_user_id');
        $pendingAt = (int) $request->session()->get('two_factor_pending_at', 0);
        $ttl = max(60, (int) config('nexora.security.two_factor_challenge_seconds', 300));

        return $userId && $pendingAt > 0 && (time() - $pendingAt) <= $ttl;
    }

    private function clearPendingChallenge(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEYS);
    }
}
