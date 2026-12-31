<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Auth::user()->orders()->latest()->paginate(10);

        return view('customer.orders.index', compact('orders') + ['title' => 'سفارش‌ها']);
    }

    public function show(Order $order)
    {
        $this->authorize('view', $order);
        $order->load(['items.product', 'items.license', 'payments', 'invoice', 'shipments', 'returnRequests']);

        return view('customer.orders.show', compact('order') + ['title' => 'سفارش '.$order->order_number]);
    }

    public function invoices()
    {
        $invoices = Invoice::where('user_id', Auth::id())->with('order')->latest()->paginate(10);

        return view('customer.invoices', compact('invoices') + ['title' => 'فاکتورها']);
    }

    public function storeReturn(Request $request, Order $order)
    {
        $this->authorize('return', $order);
        if (! $order->canRequestReturn()) {
            return back()->with('error', 'برای سفارش پرداخت‌نشده یا بازپرداخت‌شده امکان ثبت درخواست بازگشت وجود ندارد.');
        }
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:2000']], [], ['reason' => 'دلیل بازگشت']);
        // An active return blocks a duplicate; completed/rejected returns do not block a new
        // return for remaining items after a partial refund.
        if ($order->returnRequests()->whereIn('status', ['requested', 'approved', 'received', 'refund_awaiting'])->exists()) {
            return back()->with('error', 'برای این سفارش یک درخواست بازگشت فعال وجود دارد.');
        }
        $order->loadMissing('items.product');
        if ($order->items->contains(fn ($item) => $item->product && $item->product->is_returnable === false)) {
            return back()->with('error', 'طبق سیاست محصول، این سفارش قابل بازگشت نیست. برای بررسی با پشتیبانی تماس بگیرید.');
        }
        $order->returnRequests()->create(['user_id' => Auth::id(), 'reason' => $data['reason'], 'status' => 'requested']);

        return back()->with('success', 'درخواست بازگشت کالا ثبت شد و توسط پشتیبانی بررسی می‌شود.');
    }
}
