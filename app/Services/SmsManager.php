<?php

namespace App\Services;

use App\Services\Sms\LogSmsDriver;
use App\Services\Sms\SmsDriver;

/**
 * SMS provider abstraction. Disabled by default. No real SMS is sent unless
 * SMS_ENABLED=true and a real provider driver with credentials is configured.
 */
class SmsManager
{
    public function enabled(): bool
    {
        return (bool) config('nexora.sms.enabled', false) && $this->driver()->isConfigured();
    }

    public function driver(): SmsDriver
    {
        // Additional providers (e.g. Kavenegar) can be registered here later.
        return new LogSmsDriver();
    }

    public function status(): array
    {
        return [
            'enabled' => (bool) config('nexora.sms.enabled', false),
            'provider' => config('nexora.sms.provider', 'log'),
            'configured' => $this->driver()->isConfigured(),
            'active' => $this->enabled(),
        ];
    }

    public function send(string $phone, string $message): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        return $this->driver()->send($phone, $message);
    }
}
