<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReturnRequest;
use App\Models\UserNotification;
use App\Services\AuditLogger;
use App\Services\RefundService;
use Illuminate\Http\Request;

class ReturnController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('orders.view'), 403);
        $query = ReturnRequest::with(['order.items', 'user']);
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        $returns = $query->latest()->paginate(15)->withQueryString();

        return view('admin.returns.index', compact('returns') + ['title' => 'بازگشت کالا و گارانتی']);
    }

    public function update(Request $request, ReturnRequest $return, RefundService $refunds)
    {
        abort_unless(auth()->user()->hasPermission('orders.manage'), 403);
        $data = $request->validate([
            'status' => ['required', 'in:requested,approved,rejected,received,refund_awaiting,refunded'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'refund_amount' => ['nullable', 'integer', 'min:1', 'required_if:status,refunded'],
            'refund_reference' => ['nullable', 'string', 'max:190', 'required_if:status,refunded'],
            'items' => ['nullable', 'array'],
            'items.*.order_item_id' => ['required', 'integer'],
            'items.*.selected' => ['nullable'],
            'items.*.quantity' => ['nullable', 'integer', 'min:0'],
            'items.*.amount' => ['nullable', 'integer', 'min:0'],
            'restock' => ['nullable', 'boolean'],
        ], [], ['status' => 'وضعیت', 'refund_reference' => 'شماره مرجع بازپرداخت']);
        $items = [];
        foreach ($data['items'] ?? [] as $row) {
            $selected = ! array_key_exists('selected', $row) || ! empty($row['selected']);
            $quantity = (int) ($row['quantity'] ?? 0);
            if (! $selected || $quantity < 1) {
                continue;
            }
            $entry = ['order_item_id' => (int) ($row['order_item_id'] ?? 0), 'quantity' => $quantity];
            if (array_key_exists('amount', $row) && $row['amount'] !== null && $row['amount'] !== '') {
                $entry['amount'] = (int) $row['amount'];
            }
            $items[] = $entry;
        }
        try {
            $refunds->updateReturnStatus($return, $data['status'], $data['admin_note'] ?? null, auth()->id(), $data['refund_amount'] ?? null, $data['refund_reference'] ?? null, $items, $request->boolean('restock'));
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
        AuditLogger::log('order.return', 'به‌روزرسانی درخواست بازگشت #'.$return->id.' به '.$data['status'], $return);
        UserNotification::send($return->user_id, 'به‌روزرسانی درخواست بازگشت سفارش '.$return->order->order_number, 'وضعیت جدید: '.$data['status'], route('dashboard.orders.show', $return->order_id), 'order');

        return back()->with('success', 'درخواست بازگشت به‌روزرسانی شد.');
    }
}
