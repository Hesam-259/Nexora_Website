@php
    $c = $content + ['badge' => '', 'title' => '', 'highlight' => '', 'subtitle' => '', 'description' => '', 'primary_label' => '', 'primary_url' => '', 'secondary_label' => '', 'secondary_url' => '', 'image' => ''];
    $href = fn ($url) => $url ? (str_starts_with($url, 'http') || str_starts_with($url, '/') || str_starts_with($url, '#') ? $url : url($url)) : '#';
@endphp
<section class="relative overflow-hidden pt-16 pb-20 sm:pt-24 sm:pb-28">
    <div class="aurora"></div>
    <div class="absolute inset-0 grid-overlay pointer-events-none"></div>
    <div class="container-x relative z-10">
        <div class="grid items-center gap-12 lg:grid-cols-[1.15fr_0.85fr]">
            <div class="text-center lg:text-start">
                @if($c['badge'])
                    <span class="eyebrow reveal"><span class="inline-block h-1.5 w-1.5 rounded-full" style="background: var(--accent); animation: pulseDot 2s infinite;"></span> {{ $c['badge'] }}</span>
                @endif
                <h1 class="mt-5 text-3xl sm:text-5xl lg:text-6xl font-extrabold leading-[1.25] tracking-tight reveal">
                    {{ $c['title'] }}
                    @if($c['highlight'])
                        <span class="block sm:inline bg-clip-text text-transparent" style="background-image: linear-gradient(120deg, var(--primary-2), var(--accent));">{{ $c['highlight'] }}</span>
                    @endif
                </h1>
                @if($c['subtitle'])
                    <p class="mt-5 text-base sm:text-lg text-muted leading-8 max-w-2xl mx-auto lg:mx-0 reveal">{{ $c['subtitle'] }}</p>
                @endif
                @if($c['description'])
                    <div class="prose-fa mt-3 text-sm text-muted max-w-2xl mx-auto lg:mx-0">{!! $c['description'] !!}</div>
                @endif
                @if($c['primary_label'] || $c['secondary_label'])
                    <div class="mt-8 flex flex-wrap items-center justify-center lg:justify-start gap-3 reveal">
                        @if($c['primary_label'])
                            <a href="{{ $href($c['primary_url']) }}" class="btn btn-primary btn-lg">{{ $c['primary_label'] }} <x-icon name="arrow-left" class="w-5 h-5" /></a>
                        @endif
                        @if($c['secondary_label'])
                            <a href="{{ $href($c['secondary_url']) }}" class="btn btn-secondary btn-lg">{{ $c['secondary_label'] }}</a>
                        @endif
                    </div>
                @endif
                <div class="mt-8 flex flex-wrap items-center justify-center lg:justify-start gap-x-6 gap-y-2 text-xs text-muted reveal">
                    <span class="inline-flex items-center gap-1.5"><x-icon name="shield" class="w-4 h-4 text-primary2" /> پردازش محلی داده‌ها</span>
                    <span class="inline-flex items-center gap-1.5"><x-icon name="globe" class="w-4 h-4 text-primary2" /> رابط فارسی و راست‌به‌چپ</span>
                    <span class="inline-flex items-center gap-1.5"><x-icon name="map" class="w-4 h-4 text-primary2" /> خدمات حضوری در یزد</span>
                </div>
            </div>

            <div class="relative reveal">
                @if($c['image'])
                    <img src="{{ str_starts_with($c['image'], 'http') ? $c['image'] : asset('storage/'.$c['image']) }}" alt="" class="w-full rounded-3xl border border-line shadow-2xl">
                @else
                    <div class="card-glass relative p-5 sm:p-6" dir="rtl">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 rounded-full" style="background: var(--danger);"></span>
                                <span class="h-2.5 w-2.5 rounded-full" style="background: var(--warning);"></span>
                                <span class="h-2.5 w-2.5 rounded-full" style="background: var(--success);"></span>
                            </div>
                            <span class="text-xs text-muted" dir="ltr">Nexora Suite</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2.5">
                            <div class="rounded-xl p-3" style="background: var(--surface-2);">
                                <p class="text-[11px] text-muted">حضور و غیاب</p>
                                <p class="mt-1 text-sm font-bold">Nexora Attend</p>
                                <div class="mt-2 h-1.5 rounded-full" style="background: linear-gradient(90deg, var(--primary), var(--accent)); width: 78%;"></div>
                            </div>
                            <div class="rounded-xl p-3" style="background: var(--surface-2);">
                                <p class="text-[11px] text-muted">میان‌بُر طراحی</p>
                                <p class="mt-1 text-sm font-bold">Nexora Pen</p>
                                <div class="mt-2 h-1.5 rounded-full" style="background: linear-gradient(90deg, var(--accent), var(--primary)); width: 55%;"></div>
                            </div>
                            <div class="rounded-xl p-3" style="background: var(--surface-2);">
                                <p class="text-[11px] text-muted">ثبت ایده</p>
                                <p class="mt-1 text-sm font-bold">Nexora Ideas</p>
                                <div class="mt-2 h-1.5 rounded-full" style="background: linear-gradient(90deg, var(--primary2), var(--accent)); width: 64%;"></div>
                            </div>
                        </div>
                        <div class="mt-3 rounded-xl p-4" style="background: var(--surface-2);">
                            <div class="flex items-center justify-between text-xs text-muted mb-3">
                                <span>پایش فعالیت محصولات</span>
                                <span class="badge badge-success">پردازش محلی</span>
                            </div>
                            <svg viewBox="0 0 320 90" class="w-full h-24" aria-hidden="true">
                                <defs>
                                    <linearGradient id="heroLine" x1="0" y1="0" x2="1" y2="0">
                                        <stop offset="0" stop-color="var(--primary)"/>
                                        <stop offset="1" stop-color="var(--accent)"/>
                                    </linearGradient>
                                    <linearGradient id="heroFill" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0" stop-color="var(--primary)" stop-opacity="0.35"/>
                                        <stop offset="1" stop-color="var(--primary)" stop-opacity="0"/>
                                    </linearGradient>
                                </defs>
                                <path d="M0 70 C 30 60, 45 30, 75 40 S 120 70, 150 48 S 200 15, 230 30 S 280 55, 320 22 L320 90 L0 90 Z" fill="url(#heroFill)"/>
                                <path d="M0 70 C 30 60, 45 30, 75 40 S 120 70, 150 48 S 200 15, 230 30 S 280 55, 320 22" fill="none" stroke="url(#heroLine)" stroke-width="2.5" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div class="mt-3 flex items-center gap-2 text-xs text-muted">
                            <x-icon name="cpu" class="w-4 h-4 text-accent" />
                            <span>هوش مصنوعی محلی روی رایانه سازمان — بدون ارسال داده به سرور بیرونی</span>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
