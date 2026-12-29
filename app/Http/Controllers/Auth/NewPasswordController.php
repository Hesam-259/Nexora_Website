<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class NewPasswordController extends Controller
{
    public function show(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
            'title' => 'تعیین رمز عبور جدید',
        ]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [], ['email' => 'ایمیل', 'password' => 'رمز عبور']);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            // Invalidate all existing sessions and API tokens for this account.
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->apiTokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);
            event(new PasswordReset($user));
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'رمز عبور شما تغییر کرد. اکنون وارد شوید.');
        }

        return back()->withInput($request->only('email'))->withErrors(['email' => 'اطلاعات بازیابی رمز نامعتبر یا منقضی شده است.']);
    }
}
