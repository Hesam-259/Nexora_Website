<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/**
 * Development driver. It writes the SMS to the application log instead of sending it.
 * It never reports that a real message was delivered.
 */
class LogSmsDriver implements SmsDriver
{
    public function name(): string
    {
        return 'log';
    }

    public function isConfigured(): bool
    {
        return false;
    }

    public function send(string $phone, string $message): bool
    {
        Log::info('[SMS:log] to='.$phone.' message='.$message);

        return false;
    }
}
