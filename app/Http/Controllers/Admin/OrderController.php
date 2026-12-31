<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\UserNotification;
use App\Services\AuditLogger;
use App\Services\OrderService;
use App\Services\RefundService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('orders.view'), 403);
        $query = Order::with('user')->withCount('items');
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($s) => $s->where('order_number', 'like', "%{$q}%")->orWhere('billing_name', 'like', "%{$q}%")->orWhere('billing_email', 'like', "%{$q}%")->orWhere('billing_phone', 'like', "%{$q}%"));
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        if ($payment = $request->get('payment_status')) {
            $query->where('payment_status', $payment);
        }
        if ($request->filled('from')) {
            $query->where('created_at', '>=', Carbon::parse($request->from)->startOfDay());
        }
        if ($request->filled('to')) {
            $query->where('created_at', '<=', Carbon::parse($request->to)->endOfDay());
        }
        $orders = $query->latest()->paginate(15)->withQueryString();

        return view('admin.orders.index', compact('orders') + ['title' => 'سفارش‌ها']);
    }

    public function show(Order $order)
    {
        abort_unless(auth()->user()->hasPermission('orders.view'), 403);
        $order->load(['items.product', 'items.license', 'user', 'payments', 'invoice', 'shipments', 'returnRequests', 'refunds']);
        $paid = (int) Payment::where('order_id', $order->id)->whereIn('status', ['verified', 'refunded'])->sum('amount');
        if ($paid <= 0) {
            $paid = (int) $order->total;
        }
        $refunded = (int) $order->refunds->where('status', 'completed')->sum('amount');
        $refundableRemaining = max(0, $paid - $refunded);

        return view('admin.orders.show', compact('order', 'refundableRemaining') + ['title' => 'سفارش '.$order->order_number]);
    }

    public function updateStatus(Request $request, Order $order, OrderService $orders)
    {
        abort_unless(auth()->user()->hasPermission('orders.manage'), 403);
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(config('nexora.order_statuses')))],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ], [], ['status' => 'وضعیت']);
        $old = $order->status;
        try {
            $orders->transition($order, $data['status'], $request->has('admin_note') ? ($data['admin_note'] ?? null) : null, auth()->id());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        AuditLogger::log('order.status', "تغییر وضعیت سفارش {$order->order_number} از {$old} به {$data['status']}", $order);
        UserNotification::send($order->user_id, 'وضعیت سفارش '.$order->order_number.' تغییر کرد', 'وضعیت جدید: '.config('nexora.order_statuses.'.$data['status']), route('dashboard.orders.show', $order->id), 'order');

        return back()->with('success', 'وضعیت سفارش به‌روزرسانی شد.');
    }

    public function markPaid(Request $request, Order $order, OrderService $orders)
    {
        abort_unless(auth()->user()->hasPermission('orders.manage'), 403);
        $data = $request->validate([
            'provider' => ['required', 'in:manual,bank_transfer,zarinpal,other'],
            'reference' => ['required', 'string', 'max:190'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [], ['provider' => 'روش پرداخت', 'reference' => 'شماره پیگیری / مرجع پرداخت']);

        try {
            $orders->markPaid($order, $data['provider'], $data['reference'], ['note' => $data['note'] ?? null, 'confirmed_by' => auth()->id()]);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        AuditLogger::log('order.paid', "ثبت پرداخت تأییدشده برای سفارش {$order->order_number} — مرجع: {$data['reference']}", $order);

        return back()->with('success', 'پرداخت ثبت شد و لایسنس‌ها صادر گردیدند.');
    }

    public function storeShipment(Request $request, Order $order, OrderService $orders)
    {
        abort_unless(auth()->user()->hasPermission('orders.manage'), 403);
        if (! $order->isPaidForFulfillment()) {
            return back()->with('error', 'ثبت اطلاعات ارسال فقط برای سفارش پرداخت‌شده (یا دارای بازپرداخت جزئی) مجاز است.');
        }
        $data = $request->validate([
            'carrier' => ['nullable', 'string', 'max:120'],
            'tracking_code' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:pending,preparing,shipped,delivered,returned'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], ['status' => 'وضعیت ارسال']);

        try {
            $shipment = DB::transaction(function () use ($order, $data, $orders) {
                $shipment = $order->shipments()->create($data + [
                    'shipped_at' => in_array($data['status'], ['shipped', 'delivered']) ? now() : null,
                    'delivered_at' => $data['status'] === 'delivered' ? now() : null,
                ]);
                // Use the validated state machine so a shipment cannot contradict payment/refund state.
                if ($data['status'] === 'shipped' && $order->status === 'processing') {
                    $orders->transition($order, 'shipped', null, auth()->id());
                } elseif ($data['status'] === 'delivered' && in_array($order->status, ['processing', 'shipped'], true)) {
                    $orders->transition($order, 'delivered', null, auth()->id());
                }

                return $shipment;
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        AuditLogger::log('order.shipment', 'افزودن اطلاعات ارسال برای سفارش '.$order->order_number, $shipment);
        UserNotification::send($order->user_id, 'اطلاعات ارسال سفارش '.$order->order_number.' ثبت شد', 'وضعیت ارسال: '.$data['status'], route('dashboard.orders.show', $order->id), 'order');

        return back()->with('success', 'اطلاعات ارسال ثبت شد.');
    }

    public function refund(Request $request, Order $order, RefundService $refunds)
    {
        abort_unless(auth()->user()->hasPermission('orders.manage'), 403);
        $data = $request->validate([
            'refund_amount' => ['required', 'integer', 'min:1'],
            'refund_reference' => ['required', 'string', 'max:190'],
            'reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['nullable', 'array'],
            'items.*.order_item_id' => ['required', 'integer'],
            'items.*.selected' => ['nullable'],
            'items.*.quantity' => ['nullable', 'integer', 'min:0'],
            'items.*.amount' => ['nullable', 'integer', 'min:0'],
        ], [], ['refund_amount' => 'مبلغ بازپرداخت', 'refund_reference' => 'شماره مرجع بازپرداخت']);
        try {
            $refund = $refunds->completeRefund($order, (int) $data['refund_amount'], $data['refund_reference'], auth()->id(), null, $data['reason'] ?? null, $data['notes'] ?? null, $this->refundItems($data['items'] ?? []));
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        AuditLogger::log('order.refund', "ثبت بازپرداخت سفارش {$order->order_number} — مبلغ: {$data['refund_amount']} — مرجع: {$data['refund_reference']}", $refund);

        return back()->with('success', 'بازپرداخت ثبت شد.');
    }

    public function resolveDuplicate(Request $request, Order $order, Payment $payment, RefundService $refunds)
    {
        abort_unless(auth()->user()->hasPermission('orders.manage'), 403);
        if ($payment->order_id !== $order->id) {
            abort(404);
        }
        $data = $request->validate([
            'action' => ['required', 'in:refunded,dismissed'],
            'reference' => ['nullable', 'string', 'max:190', 'required_if:action,refunded'],
            'note' => ['nullable', 'string', 'max:1000', 'required_if:action,dismissed'],
        ], [], ['action' => 'اقدام', 'reference' => 'شماره مرجع بازپرداخت', 'note' => 'یادداشت']);
        try {
            $payment = $refunds->resolveDuplicateCharge($payment, $data['action'], $data['reference'] ?? null, $data['note'] ?? null, auth()->id());
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        AuditLogger::log('order.duplicate.resolve', "بررسی پرداخت تکراری سفارش {$order->order_number} — اقدام: {$data['action']}", $payment);

        return back()->with('success', $data['action'] === 'refunded' ? 'بازپرداخت پرداخت تکراری ثبت شد.' : 'بررسی پرداخت تکراری بسته شد.');
    }

    public function updateReturn(Request $request, Order $order, int $returnId, RefundService $refunds)
    {
        abort_unless(auth()->user()->hasPermission('orders.manage'), 403);
        $return = $order->returnRequests()->findOrFail($returnId);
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
        try {
            $refunds->updateReturnStatus($return, $data['status'], $data['admin_note'] ?? null, auth()->id(), $data['refund_amount'] ?? null, $data['refund_reference'] ?? null, $this->refundItems($data['items'] ?? []), $request->boolean('restock'));
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        AuditLogger::log('order.return', 'به‌روزرسانی درخواست بازگشت سفارش '.$order->order_number.' به '.$data['status'], $return);
        UserNotification::send($order->user_id, 'به‌روزرسانی درخواست بازگشت سفارش '.$order->order_number, 'وضعیت جدید: '.$data['status'], route('dashboard.orders.show', $order->id), 'order');

        return back()->with('success', 'درخواست بازگشت به‌روزرسانی شد.');
    }

    /** Keep only selected refund rows with a positive quantity (supports the checkbox UI). */
    private function refundItems(array $rows): array
    {
        $items = [];
        foreach ($rows as $row) {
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

        return $items;
    }
}
