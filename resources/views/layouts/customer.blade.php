<!DOCTYPE html>
<html lang="fa" dir="rtl" class="no-js" data-default-theme="{{ setting('theme.default', 'dark') }}">
<head>
    @include('partials.head')
</head>
<body class="antialiased">
    <a href="#main-content" class="skip-link">رفتن به محتوای اصلی</a>
    @include('partials.header')

    @php
        $nav = [
            ['route' => 'dashboard.index', 'label' => 'پیشخوان', 'icon' => 'dashboard', 'active' => request()->routeIs('dashboard.index')],
            ['route' => 'dashboard.orders.index', 'label' => 'سفارش‌ها', 'icon' => 'box', 'active' => request()->routeIs('dashboard.orders.*')],
            ['route' => 'dashboard.invoices', 'label' => 'فاکتورها', 'icon' => 'file', 'active' => request()->routeIs('dashboard.invoices')],
            ['route' => 'dashboard.licenses', 'label' => 'لایسنس‌ها', 'icon' => 'shield', 'active' => request()->routeIs('dashboard.licenses')],
            ['route' => 'dashboard.subscriptions', 'label' => 'اشتراک‌ها', 'icon' => 'refresh', 'active' => request()->routeIs('dashboard.subscriptions')],
            ['route' => 'dashboard.downloads', 'label' => 'مرکز دانلود', 'icon' => 'download', 'active' => request()->routeIs('dashboard.downloads')],
            ['route' => 'dashboard.tickets.index', 'label' => 'تیکت‌های پشتیبانی', 'icon' => 'ticket', 'active' => request()->routeIs('dashboard.tickets.*')],
            ['route' => 'dashboard.service-requests', 'label' => 'درخواست‌های حضوری', 'icon' => 'wrench', 'active' => request()->routeIs('dashboard.service-requests')],
            ['route' => 'dashboard.wishlist', 'label' => 'علاقه‌مندی‌ها', 'icon' => 'heart', 'active' => request()->routeIs('dashboard.wishlist')],
            ['route' => 'dashboard.notifications', 'label' => 'اعلان‌ها', 'icon' => 'bell', 'active' => request()->routeIs('dashboard.notifications'), 'badge' => $unreadNotifications],
            ['route' => 'dashboard.profile', 'label' => 'اطلاعات حساب', 'icon' => 'user', 'active' => request()->routeIs('dashboard.profile')],
        ];
    @endphp

    <div class="container-x py-8 lg:py-10">
        <div class="grid gap-6 lg:grid-cols-[250px_1fr] items-start">
            <aside class="card p-3 lg:sticky lg:top-24">
                <div class="flex items-center gap-3 px-2 py-3 mb-2 border-b border-line">
                    <img src="{{ auth()->user()->avatar_url }}" alt="" class="h-11 w-11 rounded-full border border-line object-cover">
                    <div class="min-w-0">
                        <p class="font-bold truncate">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-muted truncate" dir="ltr">{{ auth()->user()->email }}</p>
                    </div>
                </div>
                <nav class="flex lg:flex-col gap-1 overflow-x-auto lg:overflow-visible pb-1 lg:pb-0" aria-label="منوی پنل کاربری">
                    @foreach($nav as $item)
                        <a href="{{ route($item['route']) }}" class="sidebar-link whitespace-nowrap {{ $item['active'] ? 'is-active' : '' }}">
                            <x-icon :name="$item['icon']" class="w-4.5 h-4.5 shrink-0" style="width:1.1rem;height:1.1rem" />
                            <span>{{ $item['label'] }}</span>
                            @if(! empty($item['badge']))
                                <span class="ms-auto badge badge-primary">{{ fa_num($item['badge']) }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>
            </aside>

            <main id="main-content" class="min-w-0">
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <h1 class="text-xl sm:text-2xl font-extrabold">{{ $title ?? 'پنل کاربری' }}</h1>
                    @if(auth()->user()->isStaff())
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary btn-sm">پنل مدیریت</a>
                    @endif
                </div>
                @yield('content')
            </main>
        </div>
    </div>

    @include('partials.toasts')
    <script nonce="{{ $cspNonce ?? '' }}">document.documentElement.classList.remove('no-js');</script>
    @stack('scripts')
</body>
</html>
