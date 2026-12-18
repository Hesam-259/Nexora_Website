@php
    $isActive = function ($item) {
        $href = $item->href;
        return $href !== '#' && (request()->is(ltrim(parse_url($href, PHP_URL_PATH) ?? '/', '/')) || (request()->is('/') && $href === route('home')));
    };
@endphp
@if($announcement)
    <div class="relative z-40 border-b border-line" style="background: linear-gradient(90deg, color-mix(in srgb, var(--primary) 22%, var(--bg-2)), var(--bg-2), color-mix(in srgb, var(--accent) 16%, var(--bg-2)));">
        <div class="container-x flex flex-wrap items-center justify-center gap-x-3 gap-y-1 py-2 text-xs sm:text-sm text-center">
            <span class="inline-block h-2 w-2 rounded-full" style="background: var(--accent); animation: pulseDot 2s infinite;"></span>
            <span class="font-medium">{{ $announcement->title }}</span>
            @if($announcement->link)
                <a href="{{ $announcement->link }}" class="underline underline-offset-4 text-primary2 hover:opacity-80">{{ $announcement->button_text ?: 'مشاهده' }}</a>
            @endif
        </div>
    </div>
@endif

<header x-data="{ scrolled: false }" @scroll.window="scrolled = window.scrollY > 12" class="sticky top-0 z-50 transition-all duration-300" :class="scrolled ? 'shadow-lg' : ''" style="background: var(--header-bg); backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px); border-bottom: 1px solid var(--border);">
    <div class="container-x flex h-16 items-center justify-between gap-3" x-data="mobileMenu">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0" aria-label="Nexora — صفحه اصلی">
            <img src="{{ asset('images/logo-mark.svg') }}" alt="Nexora" class="h-9 w-9 rounded-xl">
            <span class="text-lg font-extrabold tracking-tight hidden sm:inline" dir="ltr">NEXORA</span>
        </a>

        <nav class="hidden lg:flex items-center gap-0.5" aria-label="منوی اصلی">
            @foreach($headerMenu as $item)
                <div class="relative group">
                    <a href="{{ $item->href }}" target="{{ $item->target }}" class="nav-link {{ $isActive($item) ? 'is-active' : '' }}">
                        {{ $item->title }}
                        @if($item->children->isNotEmpty())<x-icon name="chevron-down" class="inline w-3.5 h-3.5" />@endif
                    </a>
                    @if($item->children->isNotEmpty())
                        <div class="invisible absolute top-full inset-inline-start-0 pt-2 opacity-0 group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100 transition-all duration-200 z-50" style="inset-inline-start: 0; min-width: 13rem;">
                            <div class="card-glass p-1.5 space-y-0.5">
                                @foreach($item->children as $child)
                                    <a href="{{ $child->href }}" target="{{ $child->target }}" class="block rounded-lg px-3 py-2 text-sm text-muted hover:text-text hover:bg-surface2">{{ $child->title }}</a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </nav>

        <div class="flex items-center gap-1.5">
            @include('partials.theme-switcher')
            <a href="{{ route('cart.index') }}" class="btn btn-ghost btn-sm relative" aria-label="سبد خرید ({{ fa_num($cartCount) }} کالا)">
                <x-icon name="cart" class="w-5 h-5" />
                @if($cartCount > 0)
                    <span class="absolute -top-0.5 -end-0.5 flex h-4 min-w-4 items-center justify-center rounded-full px-1 text-[10px] font-bold" style="background: var(--primary); color: var(--on-primary);">{{ fa_num($cartCount) }}</span>
                @endif
            </a>
            @auth
                <a href="{{ route('dashboard.index') }}" class="btn btn-secondary btn-sm hidden sm:inline-flex">
                    <x-icon name="dashboard" class="w-4 h-4" />
                    <span>پنل من</span>
                    @if($unreadNotifications > 0)<span class="badge badge-primary">{{ fa_num($unreadNotifications) }}</span>@endif
                </a>
            @else
                <a href="{{ route('login') }}" class="btn btn-secondary btn-sm hidden sm:inline-flex">ورود</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm hidden md:inline-flex">ثبت‌نام</a>
            @endauth
            <button type="button" class="btn btn-ghost btn-sm lg:hidden" @click="toggle()" :aria-expanded="open" aria-label="منو">
                <x-icon name="menu" class="w-5 h-5" x-show="!open" />
                <x-icon name="close" class="w-5 h-5" x-show="open" x-cloak />
            </button>
        </div>

        <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 top-16 z-40 lg:hidden" style="background: var(--bg);">
            <nav class="container-x py-5 space-y-1 overflow-y-auto h-full pb-24" aria-label="منوی موبایل">
                @foreach($headerMenu as $item)
                    <a href="{{ $item->href }}" class="sidebar-link {{ $isActive($item) ? 'is-active' : '' }}" @click="close()">{{ $item->title }}</a>
                    @foreach($item->children as $child)
                        <a href="{{ $child->href }}" class="sidebar-link ps-8 text-xs" @click="close()">{{ $child->title }}</a>
                    @endforeach
                @endforeach
                <div class="divider my-4"></div>
                @auth
                    <a href="{{ route('dashboard.index') }}" class="btn btn-primary w-full" @click="close()">پنل کاربری</a>
                @else
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('login') }}" class="btn btn-secondary" @click="close()">ورود</a>
                        <a href="{{ route('register') }}" class="btn btn-primary" @click="close()">ثبت‌نام</a>
                    </div>
                @endauth
            </nav>
        </div>
    </div>
</header>
