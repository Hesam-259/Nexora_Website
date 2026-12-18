<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestEvent;
use App\Models\UserNotification;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class ServiceRequestController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('services.view'), 403);
        $query = ServiceRequest::with('product');
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")->orWhere('tracking_code', 'like', "%{$q}%")->orWhere('organization_name', 'like', "%{$q}%"));
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        $requests = $query->latest()->paginate(15)->withQueryString();

        return view('admin.service-requests.index', compact('requests') + ['title' => 'درخواست‌های خدمات حضوری']);
    }

    public function show(ServiceRequest $serviceRequest)
    {
        abort_unless(auth()->user()->hasPermission('services.view'), 403);
        $serviceRequest->load(['product', 'events', 'user']);

        return view('admin.service-requests.show', compact('serviceRequest') + ['title' => 'درخواست '.$serviceRequest->tracking_code]);
    }

    public function update(Request $request, ServiceRequest $serviceRequest)
    {
        abort_unless(auth()->user()->hasPermission('services.manage'), 403);
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(config('nexora.service_request_statuses')))],
            'quoted_amount' => ['nullable', 'integer', 'min:0'],
            'scheduled_at' => ['nullable', 'date'],
            'admin_note' => ['nullable', 'string', 'max:3000'],
            'event_note' => ['nullable', 'string', 'max:1000'],
        ], [], ['status' => 'وضعیت', 'quoted_amount' => 'مبلغ پیش‌فاکتور']);
        $oldStatus = $serviceRequest->status;
        $serviceRequest->update([
            'status' => $data['status'],
            'quoted_amount' => $data['quoted_amount'] ?? null,
            'scheduled_at' => $data['scheduled_at'] ?? null,
            'admin_note' => $data['admin_note'] ?? $serviceRequest->admin_note,
        ]);
        if ($oldStatus !== $data['status'] || ! empty($data['event_note'])) {
            ServiceRequestEvent::create([
                'service_request_id' => $serviceRequest->id,
                'user_id' => auth()->id(),
                'status' => $data['status'],
                'note' => $data['event_note'] ?? 'وضعیت به «'.config('nexora.service_request_statuses.'.$data['status']).'» تغییر کرد.',
                'created_at' => now(),
            ]);
        }
        if ($serviceRequest->user_id && $oldStatus !== $data['status']) {
            UserNotification::send($serviceRequest->user_id, 'به‌روزرسانی درخواست خدمات '.$serviceRequest->tracking_code, 'وضعیت جدید: '.config('nexora.service_request_statuses.'.$data['status']), route('track.index'), 'service');
        }
        AuditLogger::log('service.update', 'ویرایش درخواست خدمات '.$serviceRequest->tracking_code, $serviceRequest);

        return back()->with('success', 'درخواست خدمات به‌روزرسانی شد.');
    }
}
