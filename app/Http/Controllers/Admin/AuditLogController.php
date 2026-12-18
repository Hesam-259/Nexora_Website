<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('audit.view'), 403);
        $query = AuditLog::with('user');
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($s) => $s->where('action', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%"));
        }
        if ($userId = $request->get('user_id')) {
            $query->where('user_id', $userId);
        }
        $logs = $query->latest('id')->paginate(25)->withQueryString();
        $users = User::whereHas('roles')->orderBy('name')->get(['id', 'name']);

        return view('admin.audit.index', compact('logs', 'users') + ['title' => 'گزارش فعالیت‌ها']);
    }
}
