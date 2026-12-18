<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\SettingsRepository;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = app(SettingsRepository::class);

        $defaults = [
            // General
            ['site_name', 'Nexora', 'general'],
            ['site_tagline', 'فناوری، نرم‌افزار و هوش مصنوعی برای کسب‌وکارهای ایرانی', 'general'],
            ['site_description', 'Nexora نرم‌افزارهای کاربردی و هوش مصنوعی برای مدرسه‌ها، شرکت‌ها، کافه‌ها، رستوران‌ها و کسب‌وکارهای کوچک می‌سازد.', 'general'],
            ['footer_about', 'Nexora محصولات نرم‌افزاری و راهکارهای هوش مصنوعی برای کسب‌وکارها توسعه می‌دهد. خدمات حضوری ما در شهر یزد ارائه می‌شود.', 'general'],
            ['copyright_text', '© Nexora — تمام حقوق محفوظ است.', 'general'],
            ['theme.default', 'dark', 'theme'],
            // Contact — intentionally empty until the owner fills real details.
            ['contact_phone', '', 'contact'],
            ['contact_phone_secondary', '', 'contact'],
            ['contact_email', '', 'contact'],
            ['contact_address', '', 'contact'],
            ['contact_city', 'یزد', 'contact'],
            ['contact_hours', '', 'contact'],
            ['contact_map_url', '', 'contact'],
            ['contact_intro', 'پیام خود را از طریق فرم زیر برای ما بفرستید. کارشناسان Nexora در اولین فرصت پاسخ می‌دهند.', 'contact'],
            ['social_instagram', '', 'contact'],
            ['social_telegram', '', 'contact'],
            ['social_whatsapp', '', 'contact'],
            ['social_linkedin', '', 'contact'],
            ['social_github', '', 'contact'],
            // SEO
            ['seo_meta_title', 'Nexora | نرم‌افزار و هوش مصنوعی برای کسب‌وکارها', 'seo'],
            ['seo_meta_description', 'محصولات نرم‌افزاری Nexora برای حضور و غیاب، ایده‌پردازی، پشتیبان‌گیری و بهره‌وری — با پشتیبانی فارسی و خدمات حضوری در یزد.', 'seo'],
            ['seo_keywords', 'نرم افزار حضور و غیاب, هوش مصنوعی, Nexora, یزد, اتوماسیون کسب و کار', 'seo'],
            // Payment
            ['payment_instructions', 'پرداخت آنلاین در حال حاضر فعال نیست. پس از ثبت سفارش، کارشناسان ما برای هماهنگی پرداخت و تحویل با شما تماس می‌گیرند.', 'payment'],
        ];

        foreach ($defaults as [$key, $value, $group]) {
            if (! Setting::where('key', $key)->exists()) {
                $settings->set($key, $value, $group);
            }
        }
    }
}
