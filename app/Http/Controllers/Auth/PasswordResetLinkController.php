<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class PasswordResetLinkController extends Controller
{
    public function show()
    {
        return view('auth.forgot-password', ['title' => 'بازیابی رمز عبور']);
    }

    public function send(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']], [], ['email' => 'ایمیل']);

        $status = Password::sendResetLink($data);
        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', 'اگر این ایمیل در سایت ثبت شده باشد، پیوند بازیابی رمز برای آن ارسال می‌شود.');
        }

        // Do not reveal whether an email exists.
        return back()->with('success', 'اگر این ایمیل در سایت ثبت شده باشد، پیوند بازیابی رمز برای آن ارسال می‌شود.');
    }
}
