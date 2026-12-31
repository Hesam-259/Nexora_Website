@php
    $siteName = setting('site_name', 'Nexora');
    $pageTitle = isset($title) ? page_title($title) : page_title(setting('seo_meta_title'));
    $pageDesc = $metaDescription ?? setting('seo_meta_description', setting('site_description'));
    $canonical = $canonical ?? url()->current();
    $ogImageUrl = $ogImage ?? (setting('seo_og_image') ? asset('storage/'.setting('seo_og_image')) : asset('images/logo-mark.svg'));
    $defaultTheme = setting('theme.default', config('nexora.default_theme', 'dark'));
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ \Illuminate\Support\Str::limit((string) $pageDesc, 300) }}">
<meta name="robots" content="{{ $robots ?? 'index,follow' }}">
<link rel="canonical" href="{{ $canonical }}">
<meta name="theme-color" content="#05060a">
<meta property="og:type" content="{{ $ogType ?? 'website' }}">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ \Illuminate\Support\Str::limit((string) $pageDesc, 300) }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $ogImageUrl }}">
<meta property="og:locale" content="fa_IR">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $pageTitle }}">
<meta name="twitter:description" content="{{ \Illuminate\Support\Str::limit((string) $pageDesc, 300) }}">
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
<link rel="preload" href="{{ asset('fonts/Vazirmatn-Variable.woff2') }}" as="font" type="font/woff2" crossorigin>
@stack('head')
<script nonce="{{ $cspNonce ?? '' }}">
    (function () {
        try {
            var t = localStorage.getItem('nexora-theme');
            if (!t || ['dark', 'light', 'nexora'].indexOf(t) === -1) {
                t = @json($defaultTheme);
            }
            document.documentElement.setAttribute('data-theme', t);
        } catch (e) {}
    })();
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">
{
    "@@context": "https://schema.org",
    "@type": "Organization",
    "name": "{{ $siteName }}",
    "url": "{{ url('/') }}",
    "logo": "{{ asset('images/logo-full.svg') }}",
    "description": "{{ \Illuminate\Support\Str::limit((string) setting('site_description'), 200) }}",
    "address": {"@type": "PostalAddress", "addressLocality": "{{ setting('contact_city', 'یزد') }}", "addressCountry": "IR"}
}
</script>
