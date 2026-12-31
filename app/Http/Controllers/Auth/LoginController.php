<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login', ['title' => 'ورود به حساب کاربری']);
    }

    public function login(Request $request, CartService $cart)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [], ['email' => 'ایمیل', 'password' => 'رمز عبور']);

        $key = Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'تلاش‌های ناموفق زیاد بوده است. لطفاً '.ceil(RateLimiter::availableIn($key) / 60).' دقیقه دیگر دوباره تلاش کنید.',
            ]);
        }

        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password'], 'status' => 'active'], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => 'ایمیل یا رمز عبور نادرست است، یا حساب غیرفعال شده است.']);
        }

        RateLimiter::clear($key);
        $user = Auth::user();

        if ($user->two_factor_enabled && $user->two_factor_confirmed_at && ! empty($user->two_factor_secret)) {
            // Password was correct, but the login is not complete until the TOTP challenge passes.
            $remember = $request->boolean('remember');
            Auth::logout();
            $request->session()->regenerate();
            session([
                'two_factor_pending_user_id' => $user->id,
                'two_factor_pending_remember' => $remember,
                'two_factor_pending_at' => time(),
            ]);

            return redirect()->route('two-factor.challenge');
        }

        $request->session()->forget(['two_factor_pending_user_id', 'two_factor_pending_remember', 'two_factor_pending_at']);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        $cart->mergeOnLogin(Auth::id());

        return redirect()->intended(route('dashboard.index'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
