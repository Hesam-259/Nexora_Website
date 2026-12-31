<?php

namespace App\Console\Commands;

use App\Services\LicenseService;
use App\Services\OrderService;
use Illuminate\Console\Command;

class ExpireSubscriptionsCommand extends Command
{
    protected $signature = 'nexora:expire';

    protected $description = 'Reconcile verified payments, expire due subscriptions/licenses and release abandoned reservations';

    public function handle(LicenseService $licenses, OrderService $orders): int
    {
        // Reconcile first: an order with verified gateway evidence must not be cancelled or
        // have its stock/discount reservations released while settlement is pending.
        $reconciled = $orders->reconcileVerifiedPayments();
        $expired = $licenses->expireDue();
        $released = $orders->releaseExpiredReservations();
        $this->info("Settled payments: {$reconciled['settled']}, payments needing review: {$reconciled['needs_review']}, expired subscriptions: {$expired['subscriptions']}, expired licenses: {$expired['licenses']}, cancelled expired orders: {$released}");

        return self::SUCCESS;
    }
}
