<?php

namespace App\Console\Commands;

use App\Services\LicenseService;
use App\Services\OrderService;
use Illuminate\Console\Command;

class ExpireSubscriptionsCommand extends Command
{
    protected $signature = 'nexora:expire';

    protected $description = 'Expire due subscriptions/licenses and release stock reservations for abandoned unpaid orders';

    public function handle(LicenseService $licenses, OrderService $orders): int
    {
        $expired = $licenses->expireDue();
        $released = $orders->releaseExpiredReservations();
        $this->info("Expired subscriptions: {$expired['subscriptions']}, expired licenses: {$expired['licenses']}, cancelled expired orders: {$released}");

        return self::SUCCESS;
    }
}
