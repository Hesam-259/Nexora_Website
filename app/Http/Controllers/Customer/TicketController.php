<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketMessage;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TicketController extends Controller
{
    public function index()
    {
        $tickets = Auth::user()->tickets()->with(['category', 'product'])->latest('last_reply_at')->latest()->paginate(10);

        return view('customer.tickets.index', compact('tickets') + ['title' => 'تیکت‌های پشتیبانی']);
    }

    public function create()
    {
        $categories = TicketCategory::orderBy('sort_order')->get();
        $products = Product::published()->orderBy('name')->get(['id', 'name']);

        return view('customer.tickets.create', compact('categories', 'products') + ['title' => 'ثبت تیکت جدید']);
    }

    public function store(Request $request, MediaService $media)
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:250'],
            'category_id' => ['nullable', 'exists:ticket_categories,id'],
            'product_id' => ['nullable', 'exists:products,id'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'body' => ['required', 'string', 'min:10', 'max:10000'],
            'attachments' => ['nullable', 'array', 'max:3'],
            'attachments.*' => ['file', 'max:8192'],
        ], [], ['subject' => 'موضوع', 'body' => 'متن پیام', 'priority' => 'اولویت']);

        $attachments = [];
        foreach ($request->file('attachments', []) as $file) {
            try {
                $attachments[] = $media->storeAttachment($file);
            } catch (\InvalidArgumentException $e) {
                return back()->withInput()->withErrors(['attachments' => $e->getMessage()]);
            }
        }

        do {
            $number = 'TK-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        } while (Ticket::where('ticket_number', $number)->exists());

        $ticket = Ticket::create([
            'ticket_number' => $number,
            'user_id' => Auth::id(),
            'product_id' => $data['product_id'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'subject' => $data['subject'],
            'priority' => $data['priority'],
            'status' => 'open',
            'last_reply_at' => now(),
        ]);
        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'body' => $data['body'],
            'attachments' => $attachments ?: null,
        ]);

        User::whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'administrator', 'support_agent']))->get()
            ->each(fn ($u) => UserNotification::send($u->id, 'تیکت جدید: '.$ticket->subject, $ticket->ticket_number, route('admin.tickets.show', $ticket), 'ticket'));

        return redirect()->route('dashboard.tickets.show', $ticket)->with('success', 'تیکت شما ثبت شد.');
    }

    public function show(Ticket $ticket)
    {
        $this->authorize('view', $ticket);
        abort_if($ticket->user_id !== Auth::id(), 403);
        // Internal notes are excluded at the query level and never loaded for customers.
        $ticket->load([
            'messages' => fn ($q) => $q->where('is_internal_note', false)->with('user'),
            'category', 'product', 'assignee',
        ]);

        return view('customer.tickets.show', compact('ticket') + ['title' => 'تیکت '.$ticket->ticket_number]);
    }

    /** Download a customer-visible attachment. Internal-note attachments are never accessible. */
    public function downloadAttachment(Ticket $ticket, int $messageId, int $index)
    {
        $this->authorize('view', $ticket);
        abort_if($ticket->user_id !== Auth::id(), 403);
        $message = $ticket->messages()->where('is_internal_note', false)->findOrFail($messageId);
        $attachment = ($message->attachments ?? [])[$index] ?? null;
        abort_unless(is_array($attachment) && ! empty($attachment['path']), 404);
        $path = (string) $attachment['path'];
        abort_if(str_contains($path, '..') || ! str_starts_with($path, 'attachments/'), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);
        $name = preg_replace('/[\r\n"\/\\\\]/', '_', (string) ($attachment['name'] ?? 'attachment'));

        return Storage::disk('local')->download($path, $name);
    }

    public function reply(Request $request, Ticket $ticket, MediaService $media)
    {
        $this->authorize('reply', $ticket);
        abort_if($ticket->user_id !== Auth::id(), 403);
        if ($ticket->status === 'closed') {
            return back()->with('error', 'این تیکت بسته شده است. برای پیگیری جدید تیکت تازه ثبت کنید.');
        }
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:10000'],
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

        // Customers can never create internal notes; is_internal_note is fixed server-side.
        $ticket->messages()->create(['user_id' => Auth::id(), 'body' => $data['body'], 'is_internal_note' => false, 'attachments' => $attachments ?: null]);
        $ticket->update(['status' => 'open', 'last_reply_at' => now()]);

        User::whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'administrator', 'support_agent']))->get()
            ->each(fn ($u) => UserNotification::send($u->id, 'پاسخ مشتری در تیکت: '.$ticket->subject, $ticket->ticket_number, route('admin.tickets.show', $ticket), 'ticket'));

        return back()->with('success', 'پاسخ شما ثبت شد.');
    }
}
