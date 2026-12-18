@extends('layouts.public')

@section('content')
    <section class="relative overflow-hidden py-12 sm:py-16 border-b border-line">
        <div class="aurora opacity-60"></div>
        <div class="container-x relative z-10 max-w-3xl">
            <nav class="text-xs text-muted mb-4"><a href="{{ route('home') }}" class="hover:text-text">خانه</a><span class="mx-1.5">/</span><span>خدمات حضوری</span></nav>
            <span class="eyebrow mb-4"><x-icon name="map" class="w-4 h-4" /> خدمات حضوری فعلاً در شهر {{ $serviceCity }}</span>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">درخواست خدمات حضوری</h1>
            <p class="section-sub">نصب و راه‌اندازی محصولات Nexora در محل سازمان شما در شهر یزد. پس از ثبت درخواست، کارشناسان ما برای گفت‌وگو و ارائه برآورد هزینه با شما تماس می‌گیرند.</p>
            <div class="mt-5 flex flex-wrap gap-2 text-xs text-muted">
                <span class="badge badge-muted">۱. ثبت درخواست</span><span class="badge badge-muted">۲. تماس کارشناس</span><span class="badge badge-muted">۳. ارائه برآورد هزینه</span><span class="badge badge-muted">۴. زمان‌بندی و نصب</span><span class="badge badge-muted">۵. تکمیل و آموزش</span>
            </div>
        </div>
    </section>

    <section class="py-10 sm:py-14">
        <div class="container-x max-w-3xl">
            <form method="POST" action="{{ route('service-requests.store') }}" class="card p-6 sm:p-8 space-y-5" novalidate>
                @csrf
                <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="s_name" class="label mb-1.5">نام و نام خانوادگی <span class="text-danger">*</span></label>
                        <input id="s_name" name="name" value="{{ old('name', auth()->user()?->name) }}" required class="input" autocomplete="name">
                        @error('name')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="s_phone" class="label mb-1.5">شماره تماس <span class="text-danger">*</span></label>
                        <input id="s_phone" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" required class="input" dir="ltr" inputmode="tel" autocomplete="tel">
                        @error('phone')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="s_email" class="label mb-1.5">ایمیل (اختیاری)</label>
                        <input id="s_email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" class="input" dir="ltr" autocomplete="email">
                        @error('email')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="s_product" class="label mb-1.5">محصول مورد نظر</label>
                        <select id="s_product" name="product_id" class="input">
                            <option value="">— انتخاب کنید —</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" @selected((string) old('product_id') === (string) $p->id)>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="s_org_type" class="label mb-1.5">نوع سازمان <span class="text-danger">*</span></label>
                        <select id="s_org_type" name="organization_type" class="input" required>
                            @foreach($orgTypes as $key => $label)
                                <option value="{{ $key }}" @selected(old('organization_type', 'company') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('organization_type')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="s_org_name" class="label mb-1.5">نام سازمان (اختیاری)</label>
                        <input id="s_org_name" name="organization_name" value="{{ old('organization_name') }}" class="input">
                    </div>
                    <div>
                        <label for="s_city" class="label mb-1.5">شهر <span class="text-danger">*</span></label>
                        <input id="s_city" name="city" value="{{ old('city', $serviceCity) }}" required class="input">
                        <p class="mt-1 text-xs text-muted">خدمات حضوری در حال حاضر فقط در {{ $serviceCity }} ارائه می‌شود. برای شهرهای دیگر درخواست شما بررسی خواهد شد.</p>
                        @error('city')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="s_count" class="label mb-1.5">تعداد کاربران / کارکنان (تقریبی)</label>
                        <input id="s_count" type="number" name="user_count" value="{{ old('user_count') }}" min="1" class="input" dir="ltr">
                    </div>
                </div>

                <fieldset>
                    <legend class="label mb-2">خدمات مورد نیاز <span class="text-danger">*</span></legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach(['installation' => 'نصب نرم‌افزار', 'configuration' => 'پیکربندی و تنظیمات', 'ai_setup' => 'راه‌اندازی هوش مصنوعی محلی', 'training' => 'آموزش کاربران', 'consultation' => 'مشاوره فناوری', 'support' => 'پشتیبانی پس از نصب'] as $key => $label)
                            <label class="flex items-center gap-2.5 rounded-xl border border-line px-3.5 py-3 text-sm cursor-pointer hover:border-primary/60 has-[:checked]:border-primary has-[:checked]:bg-surface2">
                                <input type="checkbox" name="services[]" value="{{ $key }}" class="checkbox" @checked(in_array($key, old('services', [])))>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('services')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                </fieldset>

                <div>
                    <label for="s_setup" class="label mb-1.5">وضعیت فعلی سیستم‌ها (اختیاری)</label>
                    <textarea id="s_setup" name="current_setup" rows="3" class="input">{{ old('current_setup') }}</textarea>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="s_contact" class="label mb-1.5">روش ارتباط ترجیحی <span class="text-danger">*</span></label>
                        <select id="s_contact" name="preferred_contact" class="input" required>
                            <option value="phone" @selected(old('preferred_contact', 'phone') === 'phone')>تماس تلفنی</option>
                            <option value="email" @selected(old('preferred_contact') === 'email')>ایمیل</option>
                            <option value="sms" @selected(old('preferred_contact') === 'sms')>پیامک</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="s_desc" class="label mb-1.5">توضیحات تکمیلی</label>
                        <textarea id="s_desc" name="description" rows="4" class="input">{{ old('description') }}</textarea>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="btn btn-primary">ثبت درخواست <x-icon name="arrow-left" class="w-4 h-4" /></button>
                    <span class="text-xs text-muted">پس از ثبت، کد رهگیری دریافت می‌کنید.</span>
                </div>
            </form>
        </div>
    </section>
@endsection
