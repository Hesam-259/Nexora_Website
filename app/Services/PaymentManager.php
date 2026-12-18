<?php

namespace App\Services;

use App\Services\Payments\ManualGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\ZarinpalGateway;
use InvalidArgumentException;

class PaymentManager
{
    /** @var array<string, PaymentGateway> */
    private array $gateways;

    public function __construct()
    {
        $this->gateways = [
            'manual' => new ManualGateway(),
            'zarinpal' => new ZarinpalGateway(),
        ];
    }

    public function gateway(?string $key = null): PaymentGateway
    {
        $key ??= config('nexora.payments.default', 'manual');
        if (! isset($this->gateways[$key])) {
            throw new InvalidArgumentException('Unknown payment gateway: '.$key);
        }

        return $this->gateways[$key];
    }

    /** @return array<string, PaymentGateway> */
    public function all(): array
    {
        return $this->gateways;
    }

    /** @return array<string, PaymentGateway> */
    public function enabledGateways(): array
    {
        return array_filter($this->gateways, fn (PaymentGateway $g) => $g->isEnabled() && $g->key() !== 'manual');
    }

    public function onlineEnabled(): bool
    {
        return count($this->enabledGateways()) > 0;
    }
}
