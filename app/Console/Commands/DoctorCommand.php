<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class DoctorCommand extends Command
{
    protected $signature = 'nexora:doctor';

    protected $description = 'Check production configuration for dangerous settings without printing secrets';

    public function handle(): int
    {
        $issues = [];
        $warnings = [];

        if (app()->environment('production') === false) {
            $warnings[] = 'APP_ENV is not "production" (current: '.app()->environment().').';
        }
        if (config('app.debug')) {
            $issues[] = 'APP_DEBUG=true exposes stack traces and secrets. Set APP_DEBUG=false.';
        }
        if (empty(config('app.key'))) {
            $issues[] = 'APP_KEY is empty. Run php artisan key:generate --force.';
        }
        if (str_starts_with((string) config('app.url'), 'http://')) {
            $issues[] = 'APP_URL uses http://. Use https:// in production.';
        }
        if (! config('session.secure') && app()->environment('production')) {
            $issues[] = 'SESSION_SECURE_COOKIE is false in production. Set it to true behind HTTPS.';
        }
        if (config('session.encrypt') === false) {
            $warnings[] = 'SESSION_ENCRYPT=false. Session payloads are not encrypted at rest.';
        }
        $proxies = (string) env('TRUSTED_PROXIES', '');
        if (str_contains($proxies, '*')) {
            $issues[] = 'TRUSTED_PROXIES must not contain a wildcard (*). List explicit proxy IPs/CIDRs.';
        }
        if (config('nexora.payments.online_enabled') && empty(config('nexora.payments.gateways.zarinpal.merchant_id'))) {
            $issues[] = 'PAYMENT_ONLINE_ENABLED=true but ZARINPAL_MERCHANT_ID is empty.';
        }
        if (config('nexora.sms.enabled') && config('nexora.sms.provider') === 'log') {
            $warnings[] = 'SMS_ENABLED=true but the only configured driver is "log" (no real SMS is sent).';
        }
        if (in_array(config('mail.default'), ['log', 'array', 'null'], true)) {
            $warnings[] = 'MAIL_MAILER is '.config('mail.default').'. Password reset and notification emails are not delivered.';
        }
        if (! is_dir(storage_path('app/private'))) {
            $warnings[] = 'storage/app/private is missing. Private releases and attachments need this directory.';
        }
        if (! is_writable(storage_path())) {
            $issues[] = 'storage/ is not writable by PHP.';
        }
        if (! is_writable(base_path('bootstrap/cache'))) {
            $issues[] = 'bootstrap/cache/ is not writable by PHP.';
        }
        if (! is_link(public_path('storage')) && ! is_dir(public_path('storage'))) {
            $warnings[] = 'public/storage link is missing. Run php artisan storage:link.';
        }
        if (config('nexora.shipping.flat_rate') === null && ! config('nexora.shipping.free_shipping_enabled')) {
            $warnings[] = 'Physical shipping has no flat rate and free shipping is disabled. Physical checkout will ask for a manual quote.';
        }
        if (! config('nexora.security.require_admin_2fa', false)) {
            $warnings[] = 'NEXORA_REQUIRE_ADMIN_2FA is disabled. Administrators can access the panel with only a password; enable this policy after administrators have enrolled TOTP.';
        }

        foreach ($issues as $issue) {
            $this->error('[ERROR] '.$issue);
        }
        foreach ($warnings as $warning) {
            $this->warn('[WARN] '.$warning);
        }
        if ($issues === [] && $warnings === []) {
            $this->info('No production configuration issues found.');

            return self::SUCCESS;
        }
        if ($issues === []) {
            $this->info('No blocking configuration errors found. Review warnings above.');

            return self::SUCCESS;
        }

        return self::FAILURE;
    }
}
