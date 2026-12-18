<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->hasPermission('roles.manage'), 403);
        $roles = Role::withCount('users')->with('permissions')->orderBy('id')->get();

        return view('admin.roles.index', compact('roles') + ['title' => 'نقش‌ها و دسترسی‌ها']);
    }

    public function create()
    {
        abort_unless(auth()->user()->hasPermission('roles.manage'), 403);
        $permissions = Permission::orderBy('group')->orderBy('id')->get()->groupBy('group');

        return view('admin.roles.form', ['role' => null, 'permissions' => $permissions, 'selected' => [], 'title' => 'افزودن نقش']);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('roles.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'alpha_dash', 'unique:roles,name'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ], [], ['name' => 'نام یکتا', 'title' => 'عنوان']);
        $role = Role::create(['name' => $data['name'], 'title' => $data['title'], 'description' => $data['description'] ?? null]);
        $role->permissions()->sync($data['permissions'] ?? []);
        AuditLogger::log('role.create', 'ایجاد نقش '.$role->title, $role);

        return redirect()->route('admin.roles.edit', $role)->with('success', 'نقش ایجاد شد.');
    }

    public function edit(Role $role)
    {
        abort_unless(auth()->user()->hasPermission('roles.manage'), 403);
        $permissions = Permission::orderBy('group')->orderBy('id')->get()->groupBy('group');

        return view('admin.roles.form', ['role' => $role, 'permissions' => $permissions, 'selected' => $role->permissions->pluck('id')->all(), 'title' => 'ویرایش نقش: '.$role->title]);
    }

    public function update(Request $request, Role $role)
    {
        abort_unless(auth()->user()->hasPermission('roles.manage'), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ], [], ['title' => 'عنوان']);
        if ($role->name === 'super_admin') {
            return back()->with('error', 'دسترسی‌های نقش مدیر ارشد قابل تغییر نیست.');
        }
        $role->update(['title' => $data['title'], 'description' => $data['description'] ?? null]);
        $role->permissions()->sync($data['permissions'] ?? []);
        AuditLogger::log('role.update', 'ویرایش نقش '.$role->title, $role);

        return back()->with('success', 'نقش به‌روزرسانی شد.');
    }

    public function destroy(Role $role)
    {
        abort_unless(auth()->user()->hasPermission('roles.manage'), 403);
        if ($role->is_system) {
            return back()->with('error', 'نقش‌های سیستمی قابل حذف نیستند.');
        }
        $title = $role->title;
        $role->delete();
        AuditLogger::log('role.delete', 'حذف نقش '.$title, $role);

        return redirect()->route('admin.roles.index')->with('success', 'نقش حذف شد.');
    }
}
