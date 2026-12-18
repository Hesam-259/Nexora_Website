<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContactController extends Controller
{
    public function index()
    {
        $page = Page::with('sections')->published()->where('slug', 'contact')->first();

        return view('pages.contact', [
            'page' => $page,
            'title' => $page?->meta_title ?: 'تماس با ما',
            'metaDescription' => $page?->meta_description ?: 'راه‌های ارتباط با Nexora',
        ]);
    }

    public function store(Request $request)
    {
        if ($request->filled('website')) {
            return back()->with('success', 'پیام شما دریافت شد.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:190', 'required_without:phone'],
            'phone' => ['nullable', 'string', 'max:30', 'required_without:email'],
            'subject' => ['nullable', 'string', 'max:250'],
            'message' => ['required', 'string', 'min:5', 'max:5000'],
        ], [], ['name' => 'نام', 'email' => 'ایمیل', 'phone' => 'شماره تماس', 'subject' => 'موضوع', 'message' => 'پیام']);

        $data['ip'] = $request->ip();
        $contact = ContactMessage::create($data);

        // Notify staff who can manage messages.
        \App\Models\User::whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'administrator', 'support_agent']))->get()
            ->each(fn ($u) => UserNotification::send($u->id, 'پیام تماس جدید از '.$data['name'], mb_substr($data['message'], 0, 120), route('admin.messages.show', $contact->id), 'contact'));

        return redirect()->route('contact')->with('success', 'پیام شما با موفقیت ارسال شد. به‌زودی پاسخ می‌دهیم.');
    }
}
