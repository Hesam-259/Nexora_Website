<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('users.view'), 403);
        $query = User::with('roles')->withCount(['orders', 'tickets']);
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"));
        }
        if ($role = $request->get('role')) {
            $query->whereHas('roles', fn ($r) => $r->where('name', $role));
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        $users = $query->latest()->paginate(15)->withQueryString();
        $roles = Role::orderBy('id')->get();

        return view('admin.users.index', compact('users', 'roles') + ['title' => 'کاربران']);
    }

    public function create()
    {
        abort_unless(auth()->user()->hasPermission('users.manage'), 403);
        $roles = Role::orderBy('id')->get();

        return view('admin.users.form', ['user' => null, 'roles' => $roles, 'title' => 'افزودن کاربر']);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('users.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
            'status' => ['required', 'in:active,suspended'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ], [], ['name' => 'نام', 'email' => 'ایمیل', 'password' => 'رمز عبور']);
        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'password' => Hash::make($data['password']), 'status' => $data['status']]);
        $this->syncRoles($user, $data['roles'] ?? []);
        AuditLogger::log('user.create', 'ایجاد کاربر '.$user->email, $user);

        return redirect()->route('admin.users.edit', $user)->with('success', 'کاربر ایجاد شد.');
    }

    public function edit(User $user)
    {
        abort_unless(auth()->user()->hasPermission('users.view'), 403);
        $user->load(['roles', 'orders', 'licenses', 'tickets']);

        return view('admin.users.form', ['user' => $user, 'roles' => Role::orderBy('id')->get(), 'title' => 'ویرایش کاربر: '.$user->name]);
    }

    public function update(Request $request, User $user)
    {
        abort_unless(auth()->user()->hasPermission('users.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:active,suspended'],
            'password' => ['nullable', 'string', 'min:8'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ], [], ['name' => 'نام', 'email' => 'ایمیل']);
        if ($user->id === auth()->id() && $data['status'] !== 'active') {
            return back()->with('error', 'نمی‌توانید حساب خودتان را غیرفعال کنید.');
        }
        if ($user->isSuperAdmin() && ! auth()->user()->isSuperAdmin() && ! collect($data['roles'] ?? [])->contains(fn ($id) => Role::find($id)?->name === 'super_admin')) {
            return back()->with('error', 'فقط مدیر ارشد می‌تواند نقش مدیر ارشد را تغییر دهد.');
        }
        if (isset($data['roles']) && ! auth()->user()->isSuperAdmin() && Role::whereIn('id', $data['roles'])->where('name', 'super_admin')->exists()) {
            return back()->with('error', 'فقط مدیر ارشد می‌تواند نقش مدیر ارشد را اعطا کند.');
        }
        $update = ['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'city' => $data['city'] ?? null, 'status' => $data['status']];
        if (! empty($data['password'])) {
            $update['password'] = Hash::make($data['password']);
        }
        $user->update($update);
        if ($request->has('roles') || auth()->user()->isSuperAdmin()) {
            $this->syncRoles($user, $data['roles'] ?? []);
        }
        AuditLogger::log('user.update', 'ویرایش کاربر '.$user->email, $user);

        return back()->with('success', 'کاربر به‌روزرسانی شد.');
    }

    public function destroy(User $user)
    {
        abort_unless(auth()->user()->hasPermission('users.manage'), 403);
        if ($user->id === auth()->id()) {
            return back()->with('error', 'نمی‌توانید حساب خودتان را حذف کنید.');
        }
        if ($user->isSuperAdmin() && ! auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'فقط مدیر ارشد می‌تواند مدیر ارشد را حذف کند.');
        }
        $email = $user->email;
        // Soft-delete and anonymize personal fields. Orders, invoices, payments, licenses,
        // subscriptions and tickets stay intact for accounting and support history.
        DB::transaction(function () use ($user, $email) {
            $user->forceFill([
                'name' => 'کاربر حذف‌شده',
                'email' => 'deleted-'.$user->id.'-'.Str::lower(Str::random(6)).'@invalid.local',
                'phone' => null,
                'city' => null,
                'province' => null,
                'postal_code' => null,
                'address' => null,
                'avatar' => null,
                'status' => 'suspended',
                'anonymized_at' => now(),
                'remember_token' => null,
            ])->save();
            $user->addresses()->delete();
            $user->wishlist()->delete();
            $user->apiTokens()->update(['revoked_at' => now()]);
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
            $user->delete();
            AuditLogger::log('user.delete', 'حذف نرم و ناشناس‌سازی کاربر '.$email.' (سوابق مالی حفظ شد)', $user);
        });

        return redirect()->route('admin.users.index')->with('success', 'حساب کاربر غیرفعال و ناشناس شد. سوابق سفارش، پرداخت و لایسنس حفظ شد.');
    }

    private function syncRoles(User $user, array $roleIds): void
    {
        // Only super admins may assign or remove the super admin role.
        if (! auth()->user()->isSuperAdmin()) {
            $superId = Role::where('name', 'super_admin')->value('id');
            $roleIds = collect($roleIds)->reject(fn ($id) => (int) $id === (int) $superId)->all();
            if ($user->isSuperAdmin()) {
                return;
            }
        }
        $user->roles()->sync($roleIds);
    }
}
