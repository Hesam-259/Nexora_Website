<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Zarinpal REST v4 gateway.
 * Disabled by default. Becomes available only when PAYMENT_ONLINE_ENABLED=true and
 * ZARINPAL_MERCHANT_ID is provided. Never reports success without a verified response.
 */
class ZarinpalGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'zarinpal';
    }

    public function title(): string
    {
        return 'زرین‌پال';
    }

    public function isEnabled(): bool
    {
        $cfg = config('nexora.payments.gateways.zarinpal');

        return (bool) ($cfg['enabled'] ?? false) && ! empty($cfg['merchant_id']);
    }

    private function baseUrl(): string
    {
        $sandbox = (bool) config('nexora.payments.gateways.zarinpal.sandbox', true);

        return $sandbox ? 'https://sandbox.zarinpal.com' : 'https://payment.zarinpal.com';
    }

    private function amountRial(Order $order): int
    {
        // Prices are stored in Toman. Zarinpal expects Rial.
        return (int) $order->total * 10;
    }

    public function initiate(Order $order): array
    {
        if (! $this->isEnabled()) {
            return ['ok' => false, 'message' => 'درگاه زرین‌پال فعال نیست.'];
        }

        $merchantId = (string) config('nexora.payments.gateways.zarinpal.merchant_id');

        try {
            $response = Http::timeout(20)->acceptJson()->post($this->baseUrl().'/pg/v4/payment/request.json', [
                'merchant_id' => $merchantId,
                'amount' => $this->amountRial($order),
                'currency' => 'IRR',
                'callback_url' => route('payments.callback', ['gateway' => 'zarinpal', 'order' => $order->id]),
                'description' => 'سفارش '.$order->order_number.' — Nexora',
                'metadata' => array_filter([
                    'mobile' => $order->billing_phone,
                    'email' => $order->billing_email,
                ]),
            ]);
            $data = $response->json();
            if (($data['data']['code'] ?? null) === 100 && ! empty($data['data']['authority'])) {
                Payment::create([
                    'order_id' => $order->id,
                    'provider' => 'zarinpal',
                    'provider_ref' => $data['data']['authority'],
                    'amount' => $order->total,
                    'status' => 'pending',
                ]);

                return ['ok' => true, 'redirect' => $this->baseUrl().'/pg/StartPay/'.$data['data']['authority']];
            }
        } catch (\Throwable $e) {
            Log::warning('Zarinpal initiate failed: '.$e->getMessage());
        }

        return ['ok' => false, 'message' => 'اتصال به درگاه پرداخت ناموفق بود. لطفاً دوباره تلاش کنید.'];
    }

    public function verify(Request $request, Order $order): array
    {
        if (! $this->isEnabled()) {
            return ['verified' => false, 'message' => 'درگاه زرین‌پال فعال نیست.'];
        }
        $authority = (string) $request->query('Authority', '');
        $status = (string) $request->query('Status', '');
        $payment = Payment::where('order_id', $order->id)->where('provider', 'zarinpal')->where('provider_ref', $authority)->where('status', 'pending')->first();
        if (! $payment || $authority === '') {
            return ['verified' => false, 'message' => 'تراکنش یافت نشد.'];
        }
        if ($status !== 'OK') {
            $payment->update(['status' => 'failed']);

            return ['verified' => false, 'message' => 'پرداخت توسط کاربر لغو شد یا ناموفق بود.'];
        }

        try {
            $response = Http::timeout(20)->acceptJson()->post($this->baseUrl().'/pg/v4/payment/verify.json', [
                'merchant_id' => (string) config('nexora.payments.gateways.zarinpal.merchant_id'),
                'amount' => $this->amountRial($order),
                'authority' => $authority,
            ]);
            $data = $response->json();
            $code = $data['data']['code'] ?? null;
            if (in_array($code, [100, 101], true)) {
                $refId = (string) ($data['data']['ref_id'] ?? $authority);
                $payment->update(['status' => 'verified', 'payload' => $data, 'verified_at' => now()]);

                return ['verified' => true, 'reference' => $refId, 'payload' => $data];
            }
            $payment->update(['status' => 'failed', 'payload' => $data]);
        } catch (\Throwable $e) {
            Log::warning('Zarinpal verify failed: '.$e->getMessage());
        }

        return ['verified' => false, 'message' => 'تأیید پرداخت ناموفق بود.'];
    }
}
