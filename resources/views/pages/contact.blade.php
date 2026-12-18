@extends('layouts.public')

@section('content')
    <section class="relative overflow-hidden py-14 sm:py-16 border-b border-line">
        <div class="aurora opacity-60"></div>
        <div class="container-x relative z-10 max-w-4xl">
            <nav class="text-xs text-muted mb-4"><a href="{{ route('home') }}" class="hover:text-text">خانه</a><span class="mx-1.5">/</span><span>تماس با ما</span></nav>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">{{ $page?->title ?? 'تماس با ما' }}</h1>
            <p class="section-sub">{{ setting('contact_intro', 'پیام خود را از طریق فرم زیر برای ما بفرستید.') }}</p>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="container-x grid gap-6 lg:grid-cols-[1fr_1.2fr] items-start">
            <div class="space-y-4">
                <div class="card-glass p-6">
                    <h2 class="font-bold text-lg mb-4">راه‌های ارتباطی</h2>
                    <ul class="space-y-3.5 text-sm">
                        @if(setting('contact_phone'))
                            <li class="flex items-center gap-3"><x-icon name="phone" class="w-5 h-5 text-primary2 shrink-0" /><span class="text-muted">تلفن:</span> <a href="tel:{{ setting('contact_phone') }}" class="font-bold hover:text-primary2" dir="ltr"><bdi>{{ setting('contact_phone') }}</bdi></a></li>
                        @endif
                        @if(setting('contact_phone_secondary'))
                            <li class="flex items-center gap-3"><x-icon name="phone" class="w-5 h-5 text-primary2 shrink-0" /><span class="text-muted">تلفن دوم:</span> <a href="tel:{{ setting('contact_phone_secondary') }}" class="font-bold hover:text-primary2" dir="ltr"><bdi>{{ setting('contact_phone_secondary') }}</bdi></a></li>
                        @endif
                        @if(setting('contact_email'))
                            <li class="flex items-center gap-3"><x-icon name="mail" class="w-5 h-5 text-primary2 shrink-0" /><span class="text-muted">ایمیل:</span> <a href="mailto:{{ setting('contact_email') }}" class="font-bold hover:text-primary2" dir="ltr"><bdi>{{ setting('contact_email') }}</bdi></a></li>
                        @endif
                        @if(setting('contact_address'))
                            <li class="flex items-start gap-3"><x-icon name="map" class="w-5 h-5 text-primary2 shrink-0 mt-1" /><div><span class="text-muted">نشانی:</span><p class="font-medium mt-0.5">{{ setting('contact_address') }}</p></div></li>
                        @endif
                        @if(setting('contact_city'))
                            <li class="flex items-center gap-3"><x-icon name="map" class="w-5 h-5 text-accent shrink-0" /><span class="text-muted">خدمات حضوری:</span> <span class="font-bold">{{ setting('contact_city') }}</span></li>
                        @endif
                        @if(setting('contact_hours'))
                            <li class="flex items-center gap-3"><x-icon name="clock" class="w-5 h-5 text-primary2 shrink-0" /><span class="text-muted">ساعات پاسخ‌گویی:</span> <span class="font-medium">{{ setting('contact_hours') }}</span></li>
                        @endif
                    </ul>
                    @if(! setting('contact_phone') && ! setting('contact_email') && ! setting('contact_address'))
                        <div class="alert alert-info mt-4 text-xs leading-6">اطلاعات تماس هنوز توسط مدیر سایت تکمیل نشده است. از فرم روبه‌رو پیام بفرستید تا با شما تماس بگیریم.</div>
                    @endif
                </div>
                @if(setting('contact_map_url'))
                    <div class="card p-4">
                        <a href="{{ setting('contact_map_url') }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm w-full justify-center"><x-icon name="map" class="w-4 h-4" /> مشاهده موقعیت روی نقشه</a>
                    </div>
                @endif
                <div class="card p-6">
                    <h3 class="font-bold mb-2">پاسخ سریع‌تر می‌خواهید؟</h3>
                    <p class="text-sm text-muted leading-7 mb-4">سوالات رایج را در پرسش‌های متداول و پایگاه دانش ببینید یا درخواست خدمات حضوری ثبت کنید.</p>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('faq') }}" class="btn btn-secondary btn-sm">پرسش‌های متداول</a>
                        <a href="{{ route('service-requests.create') }}" class="btn btn-primary btn-sm">خدمات حضوری</a>
                    </div>
                </div>
            </div>

            <div class="card p-6 sm:p-8">
                <h2 class="font-bold text-lg mb-5">ارسال پیام</h2>
                <form method="POST" action="{{ route('contact.store') }}" class="space-y-4" novalidate>
                    @csrf
                    <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="c_name" class="label mb-1.5">نام و نام خانوادگی <span class="text-danger">*</span></label>
                            <input id="c_name" name="name" value="{{ old('name', auth()->user()?->name) }}" required class="input" autocomplete="name">
                            @error('name')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="c_phone" class="label mb-1.5">شماره تماس</label>
                            <input id="c_phone" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" class="input" inputmode="tel" dir="ltr" autocomplete="tel">
                            @error('phone')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div>
                        <label for="c_email" class="label mb-1.5">ایمیل</label>
                        <input id="c_email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" class="input" dir="ltr" autocomplete="email">
                        @error('email')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="c_subject" class="label mb-1.5">موضوع</label>
                        <input id="c_subject" name="subject" value="{{ old('subject') }}" class="input">
                        @error('subject')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="c_message" class="label mb-1.5">پیام <span class="text-danger">*</span></label>
                        <textarea id="c_message" name="message" rows="6" required class="input">{{ old('message') }}</textarea>
                        @error('message')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="btn btn-primary w-full sm:w-auto">ارسال پیام <x-icon name="arrow-left" class="w-4 h-4" /></button>
                    <p class="text-xs text-muted">اطلاعات شما فقط برای پاسخ به همین پیام استفاده می‌شود.</p>
                </form>
            </div>
        </div>
    </section>
@endsection
