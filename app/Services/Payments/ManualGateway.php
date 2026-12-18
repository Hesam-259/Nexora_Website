<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Http\Request;

/**
 * Manual / offline settlement. No online payment happens here.
 * Orders stay in "pending confirmation" until an administrator records verified payment evidence.
 */
class ManualGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'manual';
    }

    public function title(): string
    {
        return 'پرداخت هماهنگی‌شده (دستی)';
    }

    public function isEnabled(): bool
    {
        return true;
    }

    public function initiate(Order $order): array
    {
        return ['ok' => false, 'message' => 'پرداخت آنلاین در حال حاضر فعال نیست. سفارش شما به‌صورت درخواست خرید ثبت شد و کارشناسان ما برای هماهنگی پرداخت با شما تماس می‌گیرند.'];
    }

    public function verify(Request $request, Order $order): array
    {
        return ['verified' => false, 'message' => 'این درگاه پرداخت آنلاین را تأیید نمی‌کند.'];
    }
}
