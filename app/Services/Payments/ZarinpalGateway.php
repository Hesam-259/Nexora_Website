<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Zarinpal REST v4 gateway.
 * Disabled by default. Becomes available only when PAYMENT_ONLINE_ENABLED=true and
 * ZARINPAL_MERCHANT_ID is provided. Never reports success without a verified response.
 *
 * Verification and settlement are separate: verify() stores gateway evidence on the canonical
 * payment row as "verified_pending_settlement"; OrderService::settleVerifiedPayment() then
 * commits the order transaction and promotes the row to "verified".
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

    /**
     * Idempotent initiation: an order keeps at most one active gateway attempt.
     * A repeated request within the attempt window reuses the same authority; an
     * expired attempt is cancelled before a new one is created. The order row is
     * locked so concurrent requests cannot create two active attempts.
     */
    public function initiate(Order $order): array
    {
        if (! $this->isEnabled()) {
            return ['ok' => false, 'message' => 'درگاه زرین‌پال فعال نیست.'];
        }

        return DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $order || $order->payment_status !== 'unpaid' || (int) $order->total <= 0
                || ! in_array($order->status, ['pending_confirmation', 'pending_payment'], true)) {
                return ['ok' => false, 'message' => 'این سفارش قابل پرداخت آنلاین نیست.'];
            }

            if (Payment::where('order_id', $order->id)->where('status', 'verified_pending_settlement')->exists()) {
                return ['ok' => false, 'message' => 'پرداخت این سفارش در انتظار تسویه است؛ لطفاً با پشتیبانی تماس بگیرید.'];
            }

            $ttlMinutes = max(1, (int) config('nexora.payments.gateway_attempt_minutes', 15));
            $existing = Payment::where('order_id', $order->id)
                ->where('provider', 'zarinpal')
                ->where('status', 'pending')
                ->whereNotNull('provider_ref')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();
            if ($existing) {
                if ($existing->created_at && $existing->created_at->gt(now()->subMinutes($ttlMinutes))) {
                    // Reuse the active attempt instead of creating a second charge opportunity.
                    return ['ok' => true, 'redirect' => $this->baseUrl().'/pg/StartPay/'.$existing->provider_ref];
                }
                $existing->update(['status' => 'cancelled', 'settlement_error' => 'gateway_attempt_expired']);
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
                if (is_array($data) && ($data['data']['code'] ?? null) === 100 && ! empty($data['data']['authority'])) {
                    Payment::create([
                        'order_id' => $order->id,
                        'provider' => 'zarinpal',
                        'provider_ref' => $data['data']['authority'],
                        'amount' => $order->total,
                        'status' => 'pending',
                    ]);

                    return ['ok' => true, 'redirect' => $this->baseUrl().'/pg/StartPay/'.$data['data']['authority']];
                }
                Log::warning('Zarinpal initiate rejected.', ['order_id' => $order->id, 'response_code' => is_array($data) ? ($data['data']['code'] ?? null) : null]);
            } catch (\Throwable $e) {
                Log::warning('Zarinpal initiate failed: '.$e->getMessage(), ['order_id' => $order->id]);
            }

            return ['ok' => false, 'message' => 'اتصال به درگاه پرداخت ناموفق بود. لطفاً دوباره تلاش کنید.'];
        });
    }

    /**
     * Verify a callback. The order/payment rows are locked while the gateway is called so
     * concurrent callbacks for the same authority cannot run two verifications at once.
     */
    public function verify(Request $request, Order $order): array
    {
        if (! $this->isEnabled()) {
            return ['verified' => false, 'message' => 'درگاه زرین‌پال فعال نیست.'];
        }
        $authority = trim((string) $request->query('Authority', ''));
        $status = (string) $request->query('Status', '');
        if ($authority === '') {
            return ['verified' => false, 'message' => 'تراکنش یافت نشد.'];
        }

        return DB::transaction(function () use ($order, $authority, $status) {
            $order = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $order) {
                return ['verified' => false, 'message' => 'سفارش یافت نشد.'];
            }

            // One canonical payment row per gateway attempt, identified by authority and order.
            $payment = Payment::where('order_id', $order->id)
                ->where('provider', 'zarinpal')
                ->where('provider_ref', $authority)
                ->lockForUpdate()
                ->first();
            if (! $payment) {
                Log::warning('Zarinpal callback for unknown authority.', ['order_id' => $order->id, 'authority' => $authority]);

                return ['verified' => false, 'message' => 'تراکنش یافت نشد.'];
            }

            // Duplicate callbacks for a transaction that was already verified are idempotent.
            if (in_array($payment->status, ['verified', 'verified_pending_settlement', 'refunded', 'duplicate_charge', 'manual_review'], true)) {
                return [
                    'verified' => true,
                    'payment_id' => $payment->id,
                    'reference' => (string) ($payment->ref_id ?: $payment->provider_ref),
                    'payload' => $payment->payload ?? [],
                ];
            }
            if (in_array($payment->status, ['failed', 'duplicate'], true)) {
                return ['verified' => false, 'message' => 'این تراکنش قبلاً ناموفق ثبت شده است.'];
            }
            if ((int) $payment->amount !== (int) $order->total) {
                Log::warning('Zarinpal payment amount mismatch.', [
                    'order_id' => $order->id, 'payment_id' => $payment->id,
                    'payment_amount' => $payment->amount, 'order_total' => $order->total,
                ]);
                $payment->update(['status' => 'failed', 'settlement_error' => 'payment_amount_mismatch']);

                return ['verified' => false, 'message' => 'مبلغ تراکنش با مبلغ سفارش هم‌خوانی ندارد.'];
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
                $code = is_array($data) ? ($data['data']['code'] ?? null) : null;
                if (in_array($code, [100, 101], true)) {
                    $refId = (string) ($data['data']['ref_id'] ?? $authority);
                    // Preserve gateway verification evidence. Settlement promotes this row to verified.
                    $payment->update([
                        'status' => 'verified_pending_settlement',
                        'ref_id' => $refId,
                        'payload' => $data,
                        'verified_at' => now(),
                        'settlement_error' => null,
                    ]);

                    return ['verified' => true, 'payment_id' => $payment->id, 'reference' => $refId, 'payload' => $data];
                }
                if (is_int($code) || is_numeric($code)) {
                    $payment->update(['status' => 'failed', 'payload' => is_array($data) ? $data : null]);
                } else {
                    Log::warning('Zarinpal verify returned an unexpected response.', ['order_id' => $order->id, 'payment_id' => $payment->id]);
                }
            } catch (\Throwable $e) {
                // Network/timeout errors are not proof of failure; keep the payment retryable.
                Log::warning('Zarinpal verify request failed: '.$e->getMessage(), ['order_id' => $order->id, 'payment_id' => $payment->id]);
            }

            return ['verified' => false, 'message' => 'تأیید پرداخت ناموفق بود. لطفاً دوباره تلاش کنید یا با پشتیبانی تماس بگیرید.'];
        });
    }
}
