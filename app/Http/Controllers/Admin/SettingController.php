<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\PaymentManager;
use App\Services\SettingsRepository;
use App\Services\SmsManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function index(SettingsRepository $settings, PaymentManager $payments, SmsManager $sms)
    {
        abort_unless(auth()->user()->hasPermission('settings.manage'), 403);

        $mailMailer = config('mail.default');
        $integrations = [
            'payments' => [
                'online_enabled' => $payments->onlineEnabled(),
                'default' => config('nexora.payments.default'),
                'gateways' => collect(config('nexora.payments.gateways'))->map(fn ($g, $k) => [
                    'key' => $k,
                    'title' => $g['title'] ?? $k,
                    'enabled' => (bool) ($g['enabled'] ?? false),
                    'configured' => $k === 'manual' ? true : ! empty($g['merchant_id']),
                ])->values()->all(),
            ],
            'sms' => $sms->status(),
            'mail' => [
                'mailer' => $mailMailer,
                'configured' => ! in_array($mailMailer, ['log', 'array', 'null'], true) && config('mail.mailers.smtp.host') !== null && config('mail.mailers.smtp.host') !== '',
                'from' => config('mail.from.address'),
            ],
        ];

        return view('admin.settings.index', [
            'title' => 'تنظیمات سایت',
            'tab' => request('tab', 'general'),
            'settings' => $settings,
            'integrations' => $integrations,
        ]);
    }

    public function update(Request $request, SettingsRepository $settings)
    {
        abort_unless(auth()->user()->hasPermission('settings.manage'), 403);
        $tab = $request->input('tab', 'general');

        if ($tab === 'general') {
            $data = $request->validate([
                'site_name' => ['required', 'string', 'max:120'],
                'site_tagline' => ['nullable', 'string', 'max:255'],
                'site_description' => ['nullable', 'string', 'max:1000'],
                'default_theme' => ['required', 'in:dark,light,nexora'],
                'footer_about' => ['nullable', 'string', 'max:1000'],
                'copyright_text' => ['nullable', 'string', 'max:255'],
            ], [], ['site_name' => 'نام سایت']);
            $settings->setMany($data, 'general');
            $settings->set('theme.default', $data['default_theme'], 'theme', 'string');
        } elseif ($tab === 'contact') {
            $data = $request->validate([
                'contact_phone' => ['nullable', 'string', 'max:60'],
                'contact_phone_secondary' => ['nullable', 'string', 'max:60'],
                'contact_email' => ['nullable', 'email', 'max:190'],
                'contact_address' => ['nullable', 'string', 'max:500'],
                'contact_city' => ['nullable', 'string', 'max:100'],
                'contact_hours' => ['nullable', 'string', 'max:255'],
                'contact_map_url' => ['nullable', 'url', 'max:500'],
                'social_instagram' => ['nullable', 'url', 'max:500'],
                'social_telegram' => ['nullable', 'url', 'max:500'],
                'social_whatsapp' => ['nullable', 'url', 'max:500'],
                'social_linkedin' => ['nullable', 'url', 'max:500'],
                'social_github' => ['nullable', 'url', 'max:500'],
                'contact_intro' => ['nullable', 'string', 'max:2000'],
            ], [], ['contact_email' => 'ایمیل']);
            $settings->setMany($data, 'contact');
        } elseif ($tab === 'seo') {
            $data = $request->validate([
                'seo_meta_title' => ['nullable', 'string', 'max:255'],
                'seo_meta_description' => ['nullable', 'string', 'max:500'],
                'seo_keywords' => ['nullable', 'string', 'max:500'],
                'seo_og_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            ], [], ['seo_og_image' => 'تصویر اشتراک‌گذاری']);
            unset($data['seo_og_image']);
            if ($request->hasFile('seo_og_image')) {
                $old = $settings->get('seo_og_image');
                if ($old) {
                    Storage::disk('public')->delete($old);
                }
                $data['seo_og_image'] = $request->file('seo_og_image')->store('settings', 'public');
            }
            $settings->setMany($data, 'seo');
        } elseif ($tab === 'payment') {
            $data = $request->validate([
                'payment_instructions' => ['nullable', 'string', 'max:2000'],
            ]);
            $settings->setMany($data, 'payment');
        } elseif ($tab === 'theme') {
            $data = $request->validate(['default_theme' => ['required', 'in:dark,light,nexora']]);
            $settings->set('theme.default', $data['default_theme'], 'theme', 'string');
            $settings->setMany($data, 'theme');
        }

        AuditLogger::log('settings.update', 'به‌روزرسانی تنظیمات ('.$tab.')');

        return redirect()->route('admin.settings.index', ['tab' => $tab])->with('success', 'تنظیمات ذخیره شد.');
    }
}
