<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Models\UserNotification;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FeedbackController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('feedback.manage'), 403);
        $query = Feedback::with('product');
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($s) => $s->where('subject', 'like', "%{$q}%")->orWhere('tracking_code', 'like', "%{$q}%")->orWhere('body', 'like', "%{$q}%"));
        }
        if ($type = $request->get('type')) {
            $query->where('type', $type);
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        $feedbacks = $query->latest()->paginate(15)->withQueryString();

        return view('admin.feedback.index', compact('feedbacks') + ['title' => 'بازخورد و پیشنهادها']);
    }

    public function show(Feedback $feedback)
    {
        abort_unless(auth()->user()->hasPermission('feedback.manage'), 403);
        $feedback->load('product', 'user');

        return view('admin.feedback.show', compact('feedback') + ['title' => 'بازخورد '.$feedback->tracking_code]);
    }

    public function update(Request $request, Feedback $feedback)
    {
        abort_unless(auth()->user()->hasPermission('feedback.manage'), 403);
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(config('nexora.feedback_statuses')))],
            'type' => ['required', 'in:'.implode(',', array_keys(config('nexora.feedback_types')))],
            'admin_note' => ['nullable', 'string', 'max:3000'],
            'reply' => ['nullable', 'string', 'max:3000'],
            'is_useful' => ['nullable', 'boolean'],
        ], [], ['status' => 'وضعیت', 'type' => 'نوع']);
        $feedback->update([
            'status' => $data['status'],
            'type' => $data['type'],
            'admin_note' => $data['admin_note'] ?? null,
            'reply' => $data['reply'] ?? null,
            'is_useful' => $request->boolean('is_useful'),
        ]);
        if ($feedback->user_id && $feedback->wasChanged('reply') && $feedback->reply) {
            UserNotification::send($feedback->user_id, 'پاسخ به بازخورد شما', mb_substr($feedback->reply, 0, 120), route('feedback.thanks', $feedback->tracking_code), 'feedback');
        }
        AuditLogger::log('feedback.update', 'ویرایش بازخورد '.$feedback->tracking_code, $feedback);

        return back()->with('success', 'بازخورد به‌روزرسانی شد.');
    }

    public function destroy(Feedback $feedback)
    {
        abort_unless(auth()->user()->hasPermission('feedback.manage'), 403);
        foreach ($feedback->attachments ?? [] as $att) {
            Storage::disk('local')->delete($att['path'] ?? '');
        }
        $code = $feedback->tracking_code;
        $feedback->delete();
        AuditLogger::log('feedback.delete', 'حذف بازخورد '.$code);

        return redirect()->route('admin.feedback.index')->with('success', 'بازخورد حذف شد.');
    }

    public function downloadAttachment(Feedback $feedback, int $index)
    {
        abort_unless(auth()->user()->hasPermission('feedback.manage'), 403);
        $attachments = $feedback->attachments ?? [];
        $att = $attachments[$index] ?? null;
        abort_unless($att && ! empty($att['path']) && Storage::disk('local')->exists($att['path']), 404);

        return Storage::disk('local')->download($att['path'], $att['name'] ?? 'attachment');
    }
}
