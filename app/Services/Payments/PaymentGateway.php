<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function key(): string;

    public function title(): string;

    public function isEnabled(): bool;

    /**
     * Start a payment for the order.
     *
     * @return array{ok: bool, redirect?: string, message?: string}
     */
    public function initiate(Order $order): array;

    /**
     * Verify a payment callback. Must NEVER report success without a verified provider response.
     *
     * @return array{verified: bool, reference?: string, message?: string, payload?: array}
     */
    public function verify(Request $request, Order $order): array;
}
