@php
    $footer1 = $footerMenus['footer_1'] ?? null;
    $footer2 = $footerMenus['footer_2'] ?? null;
    $socials = [
        'instagram' => setting('social_instagram'),
        'telegram' => setting('social_telegram'),
        'whatsapp' => setting('social_whatsapp'),
        'linkedin' => setting('social_linkedin'),
        'github' => setting('social_github'),
    ];
@endphp
<footer class="relative mt-24 border-t border-line" style="background: var(--bg-2);">
    <div class="container-x py-14">
        <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr]">
            <div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
                    <img src="{{ asset('images/logo-mark.svg') }}" alt="Nexora" class="h-10 w-10 rounded-xl">
                    <span class="text-xl font-extrabold" dir="ltr">NEXORA</span>
                </a>
                <p class="mt-4 max-w-sm text-sm leading-7 text-muted">{{ setting('footer_about', 'Nexora محصولات نرم‌افزاری و راهکارهای هوش مصنوعی برای کسب‌وکارها توسعه می‌دهد.') }}</p>
                <div class="mt-5 flex flex-wrap items-center gap-3 text-sm text-muted">
                    @if(setting('contact_city'))
                        <span class="inline-flex items-center gap-1.5"><x-icon name="map" class="w-4 h-4" /> خدمات حضوری: {{ setting('contact_city') }}</span>
                    @endif
                    @if(setting('contact_email'))
                        <a href="mailto:{{ setting('contact_email') }}" class="inline-flex items-center gap-1.5 hover:text-text"><x-icon name="mail" class="w-4 h-4" /> <bdi dir="ltr">{{ setting('contact_email') }}</bdi></a>
                    @endif
                    @if(setting('contact_phone'))
                        <a href="tel:{{ setting('contact_phone') }}" class="inline-flex items-center gap-1.5 hover:text-text"><x-icon name="phone" class="w-4 h-4" /> <bdi dir="ltr">{{ setting('contact_phone') }}</bdi></a>
                    @endif
                </div>
                @if(array_filter($socials))
                    <div class="mt-4 flex items-center gap-2">
                        @foreach(array_filter($socials) as $network => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm" aria-label="{{ $network }}">
                                <x-icon :name="$network === 'whatsapp' ? 'phone' : ($network === 'github' ? 'code' : ($network === 'linkedin' ? 'globe' : $network))" class="w-4 h-4" />
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            @if($footer1)
                <div>
                    <h3 class="font-bold mb-4">{{ $footer1->location === 'footer_1' ? $footer1->name : 'لینک‌ها' }}</h3>
                    <ul class="space-y-2.5 text-sm text-muted">
                        @foreach($footer1->roots as $item)
                            <li><a href="{{ $item->href }}" class="hover:text-text transition-colors">{{ $item->title }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if($footer2)
                <div>
                    <h3 class="font-bold mb-4">{{ $footer2->name }}</h3>
                    <ul class="space-y-2.5 text-sm text-muted">
                        @foreach($footer2->roots as $item)
                            <li><a href="{{ $item->href }}" class="hover:text-text transition-colors">{{ $item->title }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <div class="mt-12 flex flex-col gap-3 border-t border-line pt-6 text-xs text-muted sm:flex-row sm:items-center sm:justify-between">
            <p>{{ setting('copyright_text', '© Nexora — تمام حقوق محفوظ است.') }}</p>
            <div class="flex items-center gap-4">
                <a href="{{ route('faq') }}" class="hover:text-text">پرسش‌های متداول</a>
                <a href="{{ route('support.index') }}" class="hover:text-text">پشتیبانی</a>
                <a href="{{ route('track.index') }}" class="hover:text-text">پیگیری درخواست</a>
            </div>
        </div>
    </div>
</footer>
