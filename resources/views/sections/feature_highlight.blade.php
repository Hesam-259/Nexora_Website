@php
    $c = $content + ['title' => '', 'description' => '', 'bullets' => [], 'image' => '', 'cta_label' => '', 'cta_url' => '', 'reverse' => false];
    $href = fn ($url) => $url ? (str_starts_with($url, 'http') || str_starts_with($url, '/') ? $url : url($url)) : '#';
@endphp
<section class="py-14 sm:py-20">
    <div class="container-x">
        <div class="card-glass overflow-hidden p-6 sm:p-10 lg:p-12 relative reveal">
            <div class="absolute inset-0 pointer-events-none" style="background: radial-gradient(circle at 85% 20%, var(--glow-1), transparent 55%);"></div>
            <div class="relative grid items-center gap-10 lg:grid-cols-2">
                <div class="{{ $c['reverse'] ? 'lg:order-2' : '' }}">
                    <h2 class="section-title">{{ $c['title'] }}</h2>
                    @if($c['description'])<div class="prose-fa mt-5 text-muted">{!! $c['description'] !!}</div>@endif
                    @if(! empty($c['bullets']))
                        <ul class="mt-6 grid gap-2.5 sm:grid-cols-2">
                            @foreach($c['bullets'] as $b)
                                <li class="flex items-start gap-2 text-sm"><x-icon name="check-circle" class="w-4.5 h-4.5 shrink-0 mt-0.5 text-accent" /> <span>{{ $b }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                    @if($c['cta_label'])
                        <a href="{{ $href($c['cta_url']) }}" class="btn btn-primary mt-7">{{ $c['cta_label'] }} <x-icon name="arrow-left" class="w-4 h-4" /></a>
                    @endif
                </div>
                <div class="{{ $c['reverse'] ? 'lg:order-1' : '' }}">
                    @if($c['image'])
                        <img src="{{ str_starts_with($c['image'], 'http') ? $c['image'] : asset('storage/'.$c['image']) }}" alt="{{ $c['title'] }}" loading="lazy" class="w-full rounded-2xl border border-line">
                    @else
                        <div class="rounded-2xl border border-line p-5" style="background: var(--bg-2);">
                            <div class="flex items-center justify-between mb-4">
                                <span class="text-xs text-muted">پیش‌نمایش محصول</span>
                                <span class="badge badge-info"><x-icon name="cpu" class="w-3.5 h-3.5" /> پردازش محلی</span>
                            </div>
                            <div class="space-y-3">
                                @foreach(['ثبت حضور و غیاب', 'مدیریت کاربران و کارکنان', 'گزارش‌ها و سوابق', 'قابلیت‌های هوش مصنوعی محلی'] as $row)
                                    <div class="flex items-center justify-between rounded-xl px-4 py-3 text-sm" style="background: var(--surface-2);">
                                        <span>{{ $row }}</span>
                                        <span class="inline-flex h-5 w-9 items-center rounded-full p-0.5" style="background: color-mix(in srgb, var(--primary) 45%, transparent);"><span class="ms-auto h-4 w-4 rounded-full bg-white"></span></span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
