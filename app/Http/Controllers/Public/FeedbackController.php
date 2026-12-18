<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Models\Product;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class FeedbackController extends Controller
{
    public function create()
    {
        $products = Product::published()->orderBy('name')->get(['id', 'name']);
        $types = config('nexora.feedback_types');

        return view('feedback.create', compact('products', 'types') + [
            'title' => 'بازخورد، پیشنهاد و انتقاد',
            'metaDescription' => 'پیشنهادها، گزارش خطا و انتقادهای خود را با Nexora در میان بگذارید.',
        ]);
    }

    public function store(Request $request, MediaService $media)
    {
        if ($request->filled('website')) {
            return redirect()->route('feedback.create')->with('success', 'بازخورد شما ثبت شد.');
        }

        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(config('nexora.feedback_types')))],
            'product_id' => ['nullable', 'exists:products,id'],
            'subject' => ['required', 'string', 'max:250'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
            'name' => [Auth::check() ? 'nullable' : 'required', 'string', 'max:150'],
            'email' => [Auth::check() ? 'nullable' : 'required', 'email', 'max:190'],
            'attachments' => ['nullable', 'array', 'max:3'],
            'attachments.*' => ['file', 'max:8192'],
        ], [], ['type' => 'نوع بازخورد', 'subject' => 'موضوع', 'body' => 'متن بازخورد', 'name' => 'نام', 'email' => 'ایمیل']);

        $attachments = [];
        foreach ($request->file('attachments', []) as $file) {
            try {
                $attachments[] = $media->storeAttachment($file);
            } catch (\InvalidArgumentException $e) {
                return back()->withInput()->withErrors(['attachments' => $e->getMessage()]);
            }
        }

        do {
            $code = 'FB-'.strtoupper(Str::random(12));
        } while (Feedback::where('tracking_code', $code)->exists());

        $feedback = Feedback::create([
            'tracking_code' => $code,
            'user_id' => Auth::id(),
            'product_id' => $data['product_id'] ?? null,
            'type' => $data['type'],
            'subject' => $data['subject'],
            'body' => $data['body'],
            'attachments' => $attachments ?: null,
            'status' => 'new',
            'name' => $data['name'] ?? Auth::user()?->name,
            'email' => $data['email'] ?? Auth::user()?->email,
            'ip' => $request->ip(),
        ]);

        User::whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'administrator', 'support_agent', 'product_manager']))->get()
            ->each(fn ($u) => UserNotification::send($u->id, 'بازخورد جدید: '.$feedback->subject, $feedback->type_label, route('admin.feedback.show', $feedback->id), 'feedback'));

        return redirect()->route('feedback.thanks', $feedback->tracking_code);
    }

    public function thanks(string $code)
    {
        $feedback = Feedback::where('tracking_code', $code)->firstOrFail();

        return view('feedback.thanks', [
            'feedback' => $feedback,
            'title' => 'بازخورد ثبت شد',
        ]);
    }
}
