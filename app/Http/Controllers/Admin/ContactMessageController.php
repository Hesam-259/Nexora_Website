<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('messages.manage'), 403);
        $query = ContactMessage::query();
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")->orWhere('subject', 'like', "%{$q}%"));
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        $messages = $query->latest()->paginate(15)->withQueryString();

        return view('admin.messages.index', compact('messages') + ['title' => 'پیام‌های تماس']);
    }

    public function show(ContactMessage $message)
    {
        abort_unless(auth()->user()->hasPermission('messages.manage'), 403);
        if ($message->status === 'new') {
            $message->update(['status' => 'read']);
        }

        return view('admin.messages.show', compact('message') + ['title' => 'پیام از '.$message->name]);
    }

    public function update(Request $request, ContactMessage $message)
    {
        abort_unless(auth()->user()->hasPermission('messages.manage'), 403);
        $data = $request->validate([
            'status' => ['required', 'in:new,read,replied,archived'],
            'admin_note' => ['nullable', 'string', 'max:3000'],
        ]);
        $message->update($data);
        AuditLogger::log('contact.update', 'ویرایش پیام تماس #'.$message->id, $message);

        return back()->with('success', 'پیام به‌روزرسانی شد.');
    }

    public function destroy(ContactMessage $message)
    {
        abort_unless(auth()->user()->hasPermission('messages.manage'), 403);
        $id = $message->id;
        $message->delete();
        AuditLogger::log('contact.delete', 'حذف پیام تماس #'.$id);

        return redirect()->route('admin.messages.index')->with('success', 'پیام حذف شد.');
    }
}
