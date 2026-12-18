<?php

namespace Tests\Feature;

use Tests\TestCase;

class DoctorCommandTest extends TestCase
{
    public function test_doctor_reports_dangerous_configuration_without_exposing_secrets(): void
    {
        config([
            'app.debug' => true,
            'app.url' => 'http://example.test',
            'nexora.payments.online_enabled' => true,
            'nexora.payments.gateways.zarinpal.merchant_id' => '',
        ]);

        $this->artisan('nexora:doctor')
            ->expectsOutputToContain('APP_DEBUG=true')
            ->expectsOutputToContain('ZARINPAL_MERCHANT_ID is empty')
            ->assertFailed();
    }
}
