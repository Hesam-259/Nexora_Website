<!DOCTYPE html>
<html lang="fa" dir="rtl" class="no-js" data-default-theme="{{ setting('theme.default', 'dark') }}">
<head>
    @include('partials.head')
</head>
<body class="antialiased min-h-screen flex flex-col">
    <div class="relative flex-1 flex items-center justify-center p-4 sm:p-6 overflow-hidden">
        <div class="aurora"></div>
        <div class="absolute inset-0 grid-overlay pointer-events-none"></div>
        <div class="relative z-10 w-full max-w-md">
            <div class="text-center mb-6">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                    <img src="{{ asset('images/logo-mark.svg') }}" alt="Nexora" class="h-12 w-12 rounded-2xl">
                    <span class="text-2xl font-extrabold" dir="ltr">NEXORA</span>
                </a>
                <h1 class="mt-4 text-xl font-extrabold">{{ $title ?? 'ورود' }}</h1>
            </div>
            <div class="card-glass p-6 sm:p-8">
                @yield('content')
            </div>
            <div class="mt-5 flex items-center justify-between text-xs text-muted">
                <a href="{{ route('home') }}" class="hover:text-text">→ بازگشت به سایت</a>
                @include('partials.theme-switcher')
            </div>
            <p class="mt-4 text-center text-[11px] text-muted">Nexora — نرم‌افزار و هوش مصنوعی برای کسب‌وکارهای ایرانی</p>
        </div>
    </div>
    @include('partials.toasts')
    <script nonce="{{ $cspNonce ?? '' }}">document.documentElement.classList.remove('no-js');</script>
</body>
</html>
