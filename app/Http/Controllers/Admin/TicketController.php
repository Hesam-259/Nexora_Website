<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\AuditLogger;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('tickets.view'), 403);
        $query = Ticket::with(['user', 'category', 'assignee', 'product']);
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($s) => $s->where('subject', 'like', "%{$q}%")->orWhere('ticket_number', 'like', "%{$q}%")->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")));
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        if ($priority = $request->get('priority')) {
            $query->where('priority', $priority);
        }
        if ($assigned = $request->get('assigned')) {
            $assigned === 'me' ? $query->where('assigned_to', auth()->id()) : $query->whereNull('assigned_to');
        }
        $tickets = $query->latest('last_reply_at')->latest()->paginate(15)->withQueryString();

        return view('admin.tickets.index', compact('tickets') + ['title' => 'تیکت‌های پشتیبانی']);
    }

    public function show(Ticket $ticket)
    {
        abort_unless(auth()->user()->hasPermission('tickets.view'), 403);
        $ticket->load(['messages.user', 'user', 'category', 'product', 'assignee']);
        $staff = User::eligibleStaff()->orderBy('name')->get(['id', 'name']);
        $categories = TicketCategory::orderBy('sort_order')->get();

        return view('admin.tickets.show', compact('ticket', 'staff', 'categories') + ['title' => 'تیکت '.$ticket->ticket_number]);
    }

    public function reply(Request $request, Ticket $ticket, MediaService $media)
    {
        abort_unless(auth()->user()->hasPermission('tickets.manage'), 403);
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:10000'],
            'is_internal_note' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:3'],
            'attachments.*' => ['file', 'max:8192'],
        ], [], ['body' => 'متن پیام']);
        $attachments = [];
        foreach ($request->file('attachments', []) as $file) {
            try {
                $attachments[] = $media->storeAttachment($file);
            } catch (\InvalidArgumentException $e) {
                return back()->withInput()->withErrors(['attachments' => $e->getMessage()]);
            }
        }
        $internal = $request->boolean('is_internal_note');
        $ticket->messages()->create([
            'user_id' => auth()->id(),
            'body' => $data['body'],
            'is_internal_note' => $internal,
            'attachments' => $attachments ?: null,
        ]);
        if (! $internal) {
            $ticket->update(['status' => 'answered', 'last_reply_at' => now()]);
            UserNotification::send($ticket->user_id, 'پاسخ پشتیبانی به تیکت '.$ticket->ticket_number, mb_substr($data['body'], 0, 120), route('dashboard.tickets.show', $ticket), 'ticket');
        }
        AuditLogger::log('ticket.reply', ($internal ? 'یادداشت داخلی' : 'پاسخ').' روی تیکت '.$ticket->ticket_number, $ticket);

        return back()->with('success', $internal ? 'یادداشت داخلی ثبت شد.' : 'پاسخ ارسال شد.');
    }

    public function downloadAttachment(Ticket $ticket, int $messageId, int $index)
    {
        abort_unless(auth()->user()->hasPermission('tickets.view'), 403);
        $message = $ticket->messages()->findOrFail($messageId);
        $attachment = ($message->attachments ?? [])[$index] ?? null;
        abort_unless(is_array($attachment) && ! empty($attachment['path']), 404);
        $path = (string) $attachment['path'];
        abort_if(str_contains($path, '..') || ! str_starts_with($path, 'attachments/'), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);
        $name = preg_replace('/[\r\n"\/\\\\]/', '_', (string) ($attachment['name'] ?? 'attachment'));

        return Storage::disk('local')->download($path, $name);
    }

    public function update(Request $request, Ticket $ticket)
    {
        abort_unless(auth()->user()->hasPermission('tickets.manage'), 403);
        $eligibleStaffIds = User::eligibleStaff()->pluck('id')->map(fn ($id) => (string) $id)->all();
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(config('nexora.ticket_statuses')))],
            'priority' => ['required', 'in:'.implode(',', array_keys(config('nexora.ticket_priorities')))],
            'assigned_to' => ['nullable', Rule::in($eligibleStaffIds)],
            'category_id' => ['nullable', 'exists:ticket_categories,id'],
        ], [], ['status' => 'وضعیت', 'priority' => 'اولویت', 'assigned_to' => 'کارشناس']);
        if ($request->filled('assigned_to')) {
            $data['assigned_to'] = (int) $data['assigned_to'];
        }
        $ticket->update($data);
        AuditLogger::log('ticket.update', 'ویرایش تیکت '.$ticket->ticket_number, $ticket);

        return back()->with('success', 'تیکت به‌روزرسانی شد.');
    }
}
