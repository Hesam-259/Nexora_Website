@extends('layouts.admin')

@section('content')
    @php
        $tabs = ['general' => 'عمومی', 'contact' => 'تماس و شبکه‌ها', 'seo' => 'سئو', 'payment' => 'پرداخت و پیام‌ها', 'theme' => 'ظاهر'];
        $tab = array_key_exists($tab, $tabs) ? $tab : 'general';
        $val = fn ($key, $default = '') => old($key, $settings->get($key, $default));
    @endphp
    <div class="mb-6"><h1 class="text-2xl font-bold">تنظیمات سایت</h1><p class="text-sm text-muted mt-1">اطلاعات تماس خالی در سایت نمایش داده نمی‌شوند. فقط اطلاعات واقعی وارد کنید.</p></div>

    <div class="flex flex-wrap gap-2 mb-5">
        @foreach($tabs as $k => $label)
            <a href="{{ route('admin.settings.index', ['tab' => $k]) }}" class="btn btn-sm {{ $tab === $k ? 'btn-primary' : 'btn-secondary' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="grid gap-5 xl:grid-cols-[1fr_360px] items-start">
        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="card p-5 md:p-7 space-y-5">
            @csrf @method('PUT')
            <input type="hidden" name="tab" value="{{ $tab }}">

            @if($tab === 'general')
                <h2 class="font-bold text-lg border-b border-line pb-3">اطلاعات عمومی</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    <div><label class="label mb-1.5" for="site_name">نام سایت <span class="text-danger">*</span></label><input id="site_name" name="site_name" value="{{ $val('site_name', 'Nexora') }}" required class="input">@error('site_name')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
                    <div><label class="label mb-1.5" for="site_tagline">شعار سایت</label><input id="site_tagline" name="site_tagline" value="{{ $val('site_tagline') }}" class="input"></div>
                    <div class="md:col-span-2"><label class="label mb-1.5" for="site_description">توضیح سایت (برای متا و فوتر)</label><textarea id="site_description" name="site_description" rows="2" class="input" maxlength="1000">{{ $val('site_description') }}</textarea></div>
                    <div class="md:col-span-2"><label class="label mb-1.5" for="footer_about">معرفی کوتاه در فوتر</label><textarea id="footer_about" name="footer_about" rows="3" class="input" maxlength="1000">{{ $val('footer_about') }}</textarea></div>
                    <div><label class="label mb-1.5" for="copyright_text">متن کپی‌رایت</label><input id="copyright_text" name="copyright_text" value="{{ $val('copyright_text') }}" class="input"></div>
                    <div><label class="label mb-1.5" for="default_theme">تم پیش‌فرض (اگر کاربر انتخابی نداشته باشد)</label><select id="default_theme" name="default_theme" class="input">@foreach(['dark' => 'تیره', 'light' => 'روشن', 'nexora' => 'نکسورا (برند)'] as $k => $v)<option value="{{ $k }}" @selected($val('default_theme', setting('theme.default', 'dark')) === $k)>{{ $v }}</option>@endforeach</select></div>
                </div>
                <button class="btn btn-primary">ذخیره تنظیمات عمومی</button>

            @elseif($tab === 'contact')
                <h2 class="font-bold text-lg border-b border-line pb-3">اطلاعات تماس</h2>
                <p class="text-xs text-muted leading-6">فیلدهای خالی در سایت نمایش داده نمی‌شوند (هیچ اطلاعات تماس ساختگی نمایش داده نمی‌شود).</p>
                <div class="grid gap-4 md:grid-cols-2">
                    <div><label class="label mb-1.5" for="contact_phone">تلفن اصلی</label><input id="contact_phone" name="contact_phone" value="{{ $val('contact_phone') }}" class="input" dir="ltr"></div>
                    <div><label class="label mb-1.5" for="contact_phone_secondary">تلفن دوم</label><input id="contact_phone_secondary" name="contact_phone_secondary" value="{{ $val('contact_phone_secondary') }}" class="input" dir="ltr"></div>
                    <div><label class="label mb-1.5" for="contact_email">ایمیل</label><input id="contact_email" type="email" name="contact_email" value="{{ $val('contact_email') }}" class="input" dir="ltr">@error('contact_email')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
                    <div><label class="label mb-1.5" for="contact_city">شهر</label><input id="contact_city" name="contact_city" value="{{ $val('contact_city') }}" class="input"></div>
                    <div class="md:col-span-2"><label class="label mb-1.5" for="contact_address">نشانی</label><input id="contact_address" name="contact_address" value="{{ $val('contact_address') }}" class="input"></div>
                    <div><label class="label mb-1.5" for="contact_hours">ساعات پاسخ‌گویی</label><input id="contact_hours" name="contact_hours" value="{{ $val('contact_hours') }}" class="input"></div>
                    <div><label class="label mb-1.5" for="contact_map_url">لینک نقشه (https)</label><input id="contact_map_url" type="url" name="contact_map_url" value="{{ $val('contact_map_url') }}" class="input" dir="ltr">@error('contact_map_url')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
                    <div class="md:col-span-2"><label class="label mb-1.5" for="contact_intro">متن معرفی صفحه تماس</label><textarea id="contact_intro" name="contact_intro" rows="2" class="input" maxlength="2000">{{ $val('contact_intro') }}</textarea></div>
                </div>
                <h2 class="font-bold text-lg border-b border-line pb-3 pt-2">شبکه‌های اجتماعی (لینک کامل)</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach(['social_instagram' => 'اینستاگرام', 'social_telegram' => 'تلگرام', 'social_whatsapp' => 'واتساپ', 'social_linkedin' => 'لینکدین', 'social_github' => 'گیت‌هاب'] as $key => $label)
                        <div><label class="label mb-1.5" for="{{ $key }}">{{ $label }}</label><input id="{{ $key }}" type="url" name="{{ $key }}" value="{{ $val($key) }}" class="input" dir="ltr" placeholder="https://...">@error($key)<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
                    @endforeach
                </div>
                <button class="btn btn-primary">ذخیره اطلاعات تماس</button>

            @elseif($tab === 'seo')
                <h2 class="font-bold text-lg border-b border-line pb-3">تنظیمات سئو</h2>
                <div class="space-y-4">
                    <div><label class="label mb-1.5" for="seo_meta_title">عنوان پیش‌فرض متا</label><input id="seo_meta_title" name="seo_meta_title" value="{{ $val('seo_meta_title') }}" class="input"></div>
                    <div><label class="label mb-1.5" for="seo_meta_description">توضیح پیش‌فرض متا</label><textarea id="seo_meta_description" name="seo_meta_description" rows="2" class="input" maxlength="500">{{ $val('seo_meta_description') }}</textarea></div>
                    <div><label class="label mb-1.5" for="seo_keywords">کلمات کلیدی (با ویرگول)</label><input id="seo_keywords" name="seo_keywords" value="{{ $val('seo_keywords') }}" class="input"></div>
                    <div>
                        <label class="label mb-1.5" for="seo_og_image">تصویر پیش‌فرض اشتراک‌گذاری (OG)</label>
                        @if($settings->get('seo_og_image'))<img src="{{ asset('storage/'.$settings->get('seo_og_image')) }}" alt="" class="h-20 rounded-lg border border-line mb-2">@endif
                        <input id="seo_og_image" type="file" name="seo_og_image" accept="image/jpeg,image/png,image/webp" class="input input-sm pt-1">
                        <p class="text-xs text-muted mt-1">JPG/PNG/WebP تا ۴ مگابایت — پیشنهاد: ۱۲۰۰×۶۳۰ پیکسل.</p>
                    </div>
                </div>
                <button class="btn btn-primary">ذخیره تنظیمات سئو</button>

            @elseif($tab === 'payment')
                <h2 class="font-bold text-lg border-b border-line pb-3">پرداخت</h2>
                <div><label class="label mb-1.5" for="payment_instructions">متن راهنمای پرداخت (به مشتری نمایش داده می‌شود)</label><textarea id="payment_instructions" name="payment_instructions" rows="4" class="input" maxlength="2000">{{ $val('payment_instructions') }}</textarea></div>
                <button class="btn btn-primary">ذخیره</button>
                <div class="divider"></div>
                <h2 class="font-bold text-lg border-b border-line pb-3">وضعیت اتصال‌ها</h2>
                <p class="text-xs text-muted leading-6">اطلاعات محرمانه اتصال‌ها (کلید درگاه، اعتبار پیامک، SMTP) فقط از متغیرهای محیطی <bdi dir="ltr">.env</bdi> خوانده می‌شود و در دیتابیس یا پنل ذخیره نمی‌شود.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach($integrations['payments']['gateways'] as $gw)
                        <div class="rounded-xl border border-line p-4 text-sm">
                            <div class="flex items-center justify-between gap-2"><span class="font-bold">{{ $gw['title'] }}</span><span class="badge {{ $gw['enabled'] ? 'badge-success' : 'badge-muted' }}">{{ $gw['enabled'] ? 'فعال' : 'غیرفعال' }}</span></div>
                            <p class="text-xs text-muted mt-2">تنظیم کلید: {{ $gw['configured'] ? 'انجام شده' : 'انجام نشده' }}</p>
                        </div>
                    @endforeach
                </div>
                <p class="text-sm">وضعیت کلی پرداخت آنلاین: <span class="badge {{ $integrations['payments']['online_enabled'] ? 'badge-success' : 'badge-warning' }}">{{ $integrations['payments']['online_enabled'] ? 'فعال' : 'غیرفعال — فقط هماهنگی دستی' }}</span></p>

            @elseif($tab === 'theme')
                <h2 class="font-bold text-lg border-b border-line pb-3">تم پیش‌فرض</h2>
                <div><label class="label mb-1.5" for="theme_default">تم پیش‌فرض سایت</label><select id="theme_default" name="default_theme" class="input max-w-xs">@foreach(['dark' => 'تیره', 'light' => 'روشن', 'nexora' => 'نکسورا (برند)'] as $k => $v)<option value="{{ $k }}" @selected($val('default_theme', setting('theme.default', 'dark')) === $k)>{{ $v }}</option>@endforeach</select><p class="text-xs text-muted mt-2">کاربر می‌تواند تم را از سربرگ تغییر دهد؛ انتخاب کاربر در مرورگر او ذخیره می‌شود.</p></div>
                <button class="btn btn-primary">ذخیره تم</button>
            @endif
        </form>

        <aside class="space-y-5 xl:sticky xl:top-24">
            <div class="card p-5 text-sm space-y-3">
                <h2 class="font-bold">وضعیت اتصال‌ها</h2>
                <div class="flex items-center justify-between gap-2"><span class="text-muted">پرداخت آنلاین</span><span class="badge {{ $integrations['payments']['online_enabled'] ? 'badge-success' : 'badge-muted' }}">{{ $integrations['payments']['online_enabled'] ? 'فعال' : 'غیرفعال' }}</span></div>
                <div class="flex items-center justify-between gap-2"><span class="text-muted">پیامک</span><span class="badge {{ ($integrations['sms']['enabled'] ?? false) ? 'badge-success' : 'badge-muted' }}">{{ ($integrations['sms']['enabled'] ?? false) ? 'فعال' : 'غیرفعال' }}</span></div>
                <div class="flex items-center justify-between gap-2"><span class="text-muted">ایمیل (SMTP)</span><span class="badge {{ ($integrations['mail']['configured'] ?? false) ? 'badge-success' : 'badge-muted' }}">{{ ($integrations['mail']['configured'] ?? false) ? 'پیکربندی‌شده' : 'حالت '.$integrations['mail']['mailer'] }}</span></div>
                <p class="text-xs text-muted leading-6">برای فعال‌سازی، متغیرهای محیطی را در <bdi dir="ltr">.env</bdi> تنظیم کنید. راهنما در <bdi dir="ltr">DEPLOYMENT.md</bdi>.</p>
            </div>
            <div class="card p-5 text-sm space-y-2">
                <h2 class="font-bold">یادآوری امنیتی</h2>
                <p class="text-xs text-muted leading-6">هرگز پرداخت را بدون تأیید واقعی بانکی/درگاهی «پرداخت‌شده» ثبت نکنید. درگاه‌ها به‌صورت پیش‌فرض غیرفعال هستند و فقط با تأیید سرور درگاه (verify) پرداخت تأیید می‌شود.</p>
            </div>
        </aside>
    </div>
@endsection
