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
        if ($result['verified'] && ! empty($result['payment_id'])) {
            try {
                $orders->settleVerifiedPayment($order, (int) $result['payment_id'], (string) $result['reference'], $result['payload'] ?? null);
            } catch (\Throwable $e) {
                // The gateway verified the payment, but the internal order settlement did not commit.
                // Never show success here; the verified payment evidence stays recoverable.
                Log::error('Payment settlement failed after gateway verification.', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'gateway' => $gateway,
                    'payment_id' => $result['payment_id'] ?? null,
                    'reference' => $result['reference'] ?? null,
                    'error' => $e->getMessage(),
                ]);
                report($e);

                return redirect()->route('checkout.thanks', $order)->with('error', 'پرداخت در درگاه تأیید شد اما ثبت نهایی سفارش انجام نشد. پرداخت شما محفوظ است و برای بررسی و تکمیل سفارش با پشتیبانی تماس بگیرید.');
            }

            return redirect()->route('checkout.thanks', $order)->with('success', 'پرداخت با موفقیت تأیید شد.');
        }

        if ($result['verified']) {
            Log::error('Gateway verification returned no canonical payment reference.', ['order_id' => $order->id, 'gateway' => $gateway]);

            return redirect()->route('checkout.thanks', $order)->with('error', 'پرداخت تأیید شد اما اطلاعات تراکنش ناقص است. لطفاً با پشتیبانی تماس بگیرید.');
        }

        return redirect()->route('checkout.thanks', $order)->with('error', $result['message'] ?? 'پرداخت ناموفق بود.');
    }
}
