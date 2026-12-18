@php $c = $content + ['title' => 'با ما در ارتباط باشید', 'subtitle' => '', 'show_form' => false]; @endphp
@php
    $items = [
        ['icon' => 'phone', 'label' => 'تلفن', 'value' => setting('contact_phone'), 'href' => setting('contact_phone') ? 'tel:'.setting('contact_phone') : null, 'ltr' => true],
        ['icon' => 'mail', 'label' => 'ایمیل', 'value' => setting('contact_email'), 'href' => setting('contact_email') ? 'mailto:'.setting('contact_email') : null, 'ltr' => true],
        ['icon' => 'map', 'label' => 'نشانی', 'value' => setting('contact_address'), 'ltr' => false],
        ['icon' => 'clock', 'label' => 'ساعات کاری', 'value' => setting('contact_hours'), 'ltr' => false],
    ];
@endphp
<section class="py-14 sm:py-20">
    <div class="container-x">
        <div class="card-glass p-7 sm:p-10 reveal relative overflow-hidden">
            <div class="absolute inset-0 pointer-events-none" style="background: radial-gradient(circle at 10% 10%, var(--glow-1), transparent 50%);"></div>
            <div class="relative grid gap-8 lg:grid-cols-2 items-start">
                <div>
                    <h2 class="section-title">{{ $c['title'] }}</h2>
                    @if($c['subtitle'])<p class="section-sub">{{ $c['subtitle'] }}</p>@endif
                    <div class="mt-7 grid gap-3 sm:grid-cols-2">
                        @foreach($items as $item)
                            @if($item['value'])
                                <div class="rounded-xl p-4 border border-line" style="background: var(--surface-2);">
                                    <p class="text-xs text-muted flex items-center gap-1.5"><x-icon :name="$item['icon']" class="w-4 h-4" /> {{ $item['label'] }}</p>
                                    @if($item['href'])
                                        <a href="{{ $item['href'] }}" class="mt-1 block font-bold text-sm hover:text-primary2" @if($item['ltr']) dir="ltr" @endif>{{ $item['value'] }}</a>
                                    @else
                                        <p class="mt-1 font-bold text-sm">{{ $item['value'] }}</p>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                        @if(setting('contact_city'))
                            <div class="rounded-xl p-4 border border-line" style="background: var(--surface-2);">
                                <p class="text-xs text-muted flex items-center gap-1.5"><x-icon name="map" class="w-4 h-4" /> شهر خدمات حضوری</p>
                                <p class="mt-1 font-bold text-sm">{{ setting('contact_city') }}</p>
                            </div>
                        @endif
                    </div>
                    @if(! setting('contact_phone') && ! setting('contact_email') && ! setting('contact_address'))
                        <p class="mt-5 text-xs text-muted leading-6">راه‌های ارتباطی هنوز توسط مدیر سایت تکمیل نشده است. لطفاً از فرم تماس استفاده کنید.</p>
                    @endif
                    <div class="mt-6 flex flex-wrap gap-2">
                        <a href="{{ route('contact') }}" class="btn btn-primary btn-sm">فرم تماس با ما</a>
                        <a href="{{ route('service-requests.create') }}" class="btn btn-secondary btn-sm">درخواست خدمات حضوری</a>
                        <a href="{{ route('track.index') }}" class="btn btn-ghost btn-sm">پیگیری درخواست</a>
                    </div>
                </div>
                <div class="rounded-2xl border border-line p-5" style="background: var(--bg-2);">
                    <p class="text-sm font-bold mb-3 flex items-center gap-2"><x-icon name="shield" class="w-4 h-4 text-accent" /> پشتیبانی و ارتباط سریع</p>
                    <ul class="space-y-3 text-sm text-muted">
                        <li class="flex gap-2"><x-icon name="check" class="w-4 h-4 text-success shrink-0 mt-1" /> ثبت تیکت پشتیبانی از طریق پنل کاربری</li>
                        <li class="flex gap-2"><x-icon name="check" class="w-4 h-4 text-success shrink-0 mt-1" /> پایگاه دانش با راهنمای نصب و عیب‌یابی</li>
                        <li class="flex gap-2"><x-icon name="check" class="w-4 h-4 text-success shrink-0 mt-1" /> پیگیری وضعیت بازخوردها و درخواست‌ها با کد رهگیری</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>
