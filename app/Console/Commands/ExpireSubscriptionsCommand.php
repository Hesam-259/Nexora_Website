<?php

namespace App\Console\Commands;

use App\Services\LicenseService;
use App\Services\OrderService;
use Illuminate\Console\Command;

class ExpireSubscriptionsCommand extends Command
{
    protected $signature = 'nexora:expire';

    protected $description = 'Expire due subscriptions/licenses, release abandoned reservations and reconcile verified payments';

    public function handle(LicenseService $licenses, OrderService $orders): int
    {
        $expired = $licenses->expireDue();
        $released = $orders->releaseExpiredReservations();
        $reconciled = $orders->reconcileVerifiedPayments();
        $this->info("Expired subscriptions: {$expired['subscriptions']}, expired licenses: {$expired['licenses']}, cancelled expired orders: {$released}, settled payments: {$reconciled['settled']}, payments needing review: {$reconciled['needs_review']}");

        return self::SUCCESS;
    }
}
