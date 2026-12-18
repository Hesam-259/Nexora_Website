<?php

namespace App\Services\Sms;

interface SmsDriver
{
    public function name(): string;

    public function isConfigured(): bool;

    public function send(string $phone, string $message): bool;
}
