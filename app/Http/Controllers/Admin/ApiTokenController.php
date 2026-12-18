<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiTokenController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->hasPermission('settings.manage'), 403);
        $tokens = ApiToken::with('user')->latest()->paginate(20);
        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        $abilities = config('nexora.api.abilities', []);

        return view('admin.api-tokens.index', compact('tokens', 'users', 'abilities') + ['title' => 'کلیدهای API']);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('settings.manage'), 403);
        $valid = array_keys(config('nexora.api.abilities', []));
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['string', 'in:'.implode(',', array_merge($valid, ['*']))],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ], [], ['name' => 'نام توکن', 'user_id' => 'کاربر', 'abilities' => 'دسترسی‌ها']);

        $plain = 'nxr_'.Str::random(48);
        $token = ApiToken::create([
            'user_id' => $data['user_id'],
            'name' => $data['name'],
            'token_hash' => hash('sha256', $plain),
            'abilities' => array_values(array_unique($data['abilities'])),
            'expires_at' => $data['expires_at'] ?? null,
        ]);
        AuditLogger::log('api_token.create', 'ایجاد کلید API «'.$token->name.'» برای کاربر #'.$token->user_id.' با دسترسی‌های: '.implode(', ', $token->abilities), $token);

        // Plain value is shown once via flash data and never stored in the database or logs.
        return redirect()->route('admin.api-tokens.index')->with('success', 'کلید API ایجاد شد. این مقدار فقط یک بار نمایش داده می‌شود.')->with('new_api_token', $plain);
    }

    public function revoke(ApiToken $token)
    {
        abort_unless(auth()->user()->hasPermission('settings.manage'), 403);
        $token->update(['revoked_at' => now()]);
        AuditLogger::log('api_token.revoke', 'لغو کلید API «'.$token->name.'» (#'.$token->id.')', $token);

        return back()->with('success', 'کلید API لغو شد.');
    }
}
