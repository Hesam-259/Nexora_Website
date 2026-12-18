<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function show()
    {
        return view('auth.register', ['title' => 'ثبت‌نام']);
    }

    public function register(Request $request, CartService $cart)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [], ['name' => 'نام و نام خانوادگی', 'email' => 'ایمیل', 'phone' => 'شماره تماس', 'password' => 'رمز عبور']);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'status' => 'active',
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $cart->mergeOnLogin($user->id);

        return redirect()->route('dashboard.index')->with('success', 'حساب کاربری شما ساخته شد. خوش آمدید!');
    }
}
