<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\PaymentManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function callback(Request $request, string $gateway, Order $order, PaymentManager $payments, OrderService $orders)
    {
        try {
            $driver = $payments->gateway($gateway);
        } catch (\InvalidArgumentException) {
            abort(404);
        }
        if ($gateway === 'manual' || ! $driver->isEnabled()) {
            return redirect()->route('checkout.thanks', $order)->with('error', 'این درگاه پرداخت فعال نیست.');
        }

        $result = $driver->verify($request, $order);
        if ($result['verified']) {
            try {
                $orders->markPaid($order, $gateway, $result['reference'], $result['payload'] ?? null);
            } catch (\Throwable $e) {
                Log::error('Payment markPaid failed after verification: '.$e->getMessage());
                report($e);
            }

            return redirect()->route('checkout.thanks', $order)->with('success', 'پرداخت با موفقیت تأیید شد.');
        }

        return redirect()->route('checkout.thanks', $order)->with('error', $result['message'] ?? 'پرداخت ناموفق بود.');
    }
}
