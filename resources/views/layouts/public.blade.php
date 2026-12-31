<!DOCTYPE html>
<html lang="fa" dir="rtl" class="no-js" data-default-theme="{{ setting('theme.default', 'dark') }}">
<head>
    @include('partials.head')
</head>
<body class="antialiased">
    <a href="#main-content" class="skip-link">رفتن به محتوای اصلی</a>
    @include('partials.header')
    <main id="main-content" class="relative">
        @yield('content')
    </main>
    @include('partials.footer')
    @include('partials.toasts')
    <script nonce="{{ $cspNonce ?? '' }}">document.documentElement.classList.remove('no-js');</script>
    @stack('scripts')
</body>
</html>
