<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function edit()
    {
        $addresses = Auth::user()->addresses()->orderByDesc('is_default')->get();

        return view('customer.profile', compact('addresses') + ['title' => 'اطلاعات حساب']);
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:1000'],
        ], [], ['name' => 'نام', 'email' => 'ایمیل', 'phone' => 'شماره تماس']);

        $user->update($data);

        return back()->with('success', 'اطلاعات حساب به‌روزرسانی شد.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [], ['current_password' => 'رمز عبور فعلی', 'password' => 'رمز عبور جدید']);

        $user = Auth::user();
        $user->update([
            'password' => Hash::make($data['password']),
            'remember_token' => Str::random(60),
        ]);
        // Invalidate every other session and revoke API tokens after a password change.
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', session()->getId())
            ->delete();
        $user->apiTokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);

        return back()->with('success', 'رمز عبور تغییر کرد و سایر نشست‌ها بسته شدند.');
    }

    public function storeAddress(Request $request)
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:100'],
            'recipient_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:1000'],
            'postal_code' => ['nullable', 'string', 'max:20'],
        ]);
        Auth::user()->addresses()->create($data + ['is_default' => Auth::user()->addresses()->count() === 0]);

        return back()->with('success', 'نشانی جدید ذخیره شد.');
    }

    public function deleteAddress(int $id)
    {
        Auth::user()->addresses()->whereKey($id)->delete();

        return back()->with('success', 'نشانی حذف شد.');
    }
}
