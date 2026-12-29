<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PaymentManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function __construct(private CartService $cart, private PaymentManager $payments) {}

    public function index()
    {
        $summary = $this->cart->summary();
        if ($summary['items']->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'سبد خرید شما خالی است.');
        }
        if (! empty($summary['issues'])) {
            return redirect()->route('cart.index')->with('error', 'برخی از محصولات سبد خرید در حال حاضر قابل خرید نیستند. لطفاً سبد خرید را به‌روزرسانی کنید.');
        }
        $addresses = Auth::user()->addresses()->orderByDesc('is_default')->get();
        $onlineEnabled = $this->payments->onlineEnabled();
        $idempotencyKey = session('checkout_idempotency_key') ?: (string) Str::uuid();
        session(['checkout_idempotency_key' => $idempotencyKey]);

        return view('checkout.index', $summary + [
            'addresses' => $addresses,
            'onlineEnabled' => $onlineEnabled,
            'idempotencyKey' => $idempotencyKey,
            'title' => 'تکمیل سفارش',
            'metaDescription' => 'ثبت سفارش در Nexora',
        ]);
    }

    public function store(Request $request, OrderService $orders)
    {
        $validated = $request->validate([
            'billing_name' => ['required', 'string', 'max:150'],
            'billing_phone' => ['required', 'string', 'max:30'],
            'billing_email' => ['nullable', 'email', 'max:190'],
            'customer_note' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'address_id' => ['nullable', 'integer'],
            'recipient_name' => ['nullable', 'string', 'max:150'],
            'shipping_phone' => ['nullable', 'string', 'max:30'],
            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'postal_code' => ['nullable', 'string', 'max:20'],
        ], [], [
            'billing_name' => 'نام', 'billing_phone' => 'شماره تماس', 'billing_email' => 'ایمیل',
        ]);

        $summary = $this->cart->summary();
        $shippingAddress = null;
        if ($summary['requires_shipping']) {
            if (! empty($validated['address_id'])) {
                $address = Auth::user()->addresses()->find($validated['address_id']);
                if (! $address) {
                    return back()->withInput()->withErrors(['address_id' => 'نشانی انتخاب‌شده معتبر نیست.']);
                }
                $shippingAddress = $address->toShippingArray();
            } else {
                $req = $request->validate([
                    'recipient_name' => ['required', 'string', 'max:150'],
                    'shipping_phone' => ['required', 'string', 'max:30'],
                    'province' => ['nullable', 'string', 'max:100'],
                    'city' => ['required', 'string', 'max:100'],
                    'address' => ['required', 'string', 'max:1000'],
                    'postal_code' => ['nullable', 'string', 'max:20'],
                ], [], ['recipient_name' => 'نام گیرنده', 'shipping_phone' => 'شماره تماس گیرنده', 'city' => 'شهر', 'address' => 'نشانی']);
                $shippingAddress = [
                    'recipient_name' => $req['recipient_name'],
                    'phone' => $req['shipping_phone'],
                    'province' => $req['province'] ?? null,
                    'city' => $req['city'],
                    'address' => $req['address'],
                    'postal_code' => $req['postal_code'] ?? null,
                ];
            }
        }

        try {
            $order = $orders->createFromCart(Auth::user(), [
                'billing_name' => $validated['billing_name'],
                'billing_phone' => $validated['billing_phone'],
                'billing_email' => $validated['billing_email'] ?? Auth::user()->email,
                'customer_note' => $validated['customer_note'] ?? null,
                'shipping_address' => $shippingAddress,
                'idempotency_key' => $validated['idempotency_key'] ?? session('checkout_idempotency_key') ?: (string) Str::uuid(),
            ]);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('checkout.thanks', $order->id);
    }

    public function thanks(Order $order)
    {
        $this->authorize('view', $order);
        $order->load(['items', 'payments', 'invoice']);
        $onlineEnabled = $this->payments->onlineEnabled();

        return view('checkout.thanks', [
            'order' => $order,
            'onlineEnabled' => $onlineEnabled,
            'title' => 'سفارش ثبت شد',
            'metaDescription' => 'جزئیات سفارش '.$order->order_number,
        ]);
    }

    public function pay(Request $request, Order $order, OrderService $orders)
    {
        $this->authorize('view', $order);
        if ($order->payment_status === 'paid') {
            return redirect()->route('checkout.thanks', $order)->with('success', 'این سفارش قبلاً پرداخت شده است.');
        }
        $gatewayKey = $request->input('gateway', 'zarinpal');
        $gateway = $this->payments->gateway($gatewayKey);
        if (! $gateway->isEnabled() || $gatewayKey === 'manual') {
            return redirect()->route('checkout.thanks', $order)->with('error', 'پرداخت آنلاین در حال حاضر فعال نیست. سفارش شما ثبت شده و کارشناسان ما برای هماهنگی پرداخت تماس می‌گیرند.');
        }
        $result = $gateway->initiate($order);
        if ($result['ok'] && ! empty($result['redirect'])) {
            return redirect()->away($result['redirect']);
        }

        return redirect()->route('checkout.thanks', $order)->with('error', $result['message'] ?? 'اتصال به درگاه پرداخت ناموفق بود.');
    }
}
