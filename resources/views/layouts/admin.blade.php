<!DOCTYPE html>
<html lang="fa" dir="rtl" class="no-js" data-default-theme="{{ setting('theme.default', 'dark') }}">
<head>
    @include('partials.head', ['robots' => 'noindex,nofollow'])
    @stack('head')
</head>
<body class="antialiased" x-data="{ sidebar: false }">
    <a href="#main-content" class="skip-link">رفتن به محتوای اصلی</a>

    @php
        $user = auth()->user();
        $groups = [
            'عمومی' => [
                ['admin.dashboard', 'داشبورد', 'dashboard', 'dashboard.view'],
            ],
            'فروش و سفارش‌ها' => [
                ['admin.orders.index', 'سفارش‌ها', 'box', 'orders.view'],
                ['admin.invoices.index', 'فاکتورها', 'file', 'orders.view'],
                ['admin.discounts.index', 'کدهای تخفیف', 'flag', 'discounts.manage'],
                ['admin.licenses.index', 'لایسنس‌ها', 'shield', 'licenses.manage'],
                ['admin.subscriptions.index', 'اشتراک‌ها', 'refresh', 'subscriptions.manage'],
                ['admin.returns.index', 'بازگشت کالا', 'refresh', 'orders.view'],
            ],
            'کاتالوگ' => [
                ['admin.products.index', 'محصولات', 'layers', 'products.view'],
                ['admin.categories.index', 'دسته‌بندی محصولات', 'layers', 'products.manage'],
                ['admin.inventory.index', 'انبار و موجودی', 'box', 'inventory.manage'],
            ],
            'پشتیبانی' => [
                ['admin.tickets.index', 'تیکت‌ها', 'ticket', 'tickets.view'],
                ['admin.ticket-categories.index', 'دسته‌بندی تیکت‌ها', 'ticket', 'tickets.manage'],
                ['admin.feedback.index', 'بازخوردها', 'message', 'feedback.manage'],
                ['admin.messages.index', 'پیام‌های تماس', 'mail', 'messages.manage'],
                ['admin.service-requests.index', 'خدمات حضوری', 'wrench', 'services.view'],
            ],
            'محتوای سایت' => [
                ['admin.pages.index', 'صفحات', 'file', 'content.manage'],
                ['admin.menus.index', 'منوها', 'menu', 'content.manage'],
                ['admin.blog-posts.index', 'وبلاگ', 'edit', 'content.manage'],
                ['admin.blog-categories.index', 'دسته‌بندی وبلاگ', 'layers', 'content.manage'],
                ['admin.faqs.index', 'پرسش‌های متداول', 'message', 'content.manage'],
                ['admin.faq-categories.index', 'دسته‌بندی پرسش‌ها', 'layers', 'content.manage'],
                ['admin.kb-articles.index', 'پایگاه دانش', 'book', 'content.manage'],
                ['admin.kb-categories.index', 'دسته‌بندی پایگاه دانش', 'layers', 'content.manage'],
                ['admin.banners.index', 'بنرها و اعلان‌ها', 'flag', 'content.manage'],
                ['admin.testimonials.index', 'نظرات مشتریان', 'star', 'content.manage'],
                ['admin.media.index', 'کتابخانه رسانه', 'eye', 'content.manage'],
            ],
            'کاربران' => [
                ['admin.users.index', 'کاربران', 'users', 'users.view'],
                ['admin.roles.index', 'نقش‌ها و دسترسی‌ها', 'lock', 'roles.manage'],
            ],
            'سیستم' => [
                ['admin.settings.index', 'تنظیمات سایت', 'settings', 'settings.manage'],
                ['admin.api-tokens.index', 'کلیدهای API', 'lock', 'settings.manage'],
                ['admin.audit.index', 'گزارش فعالیت‌ها', 'chart', 'audit.view'],
                ['admin.security.show', 'امنیت حساب مدیر', 'lock', 'admin.access'],
            ],
        ];
    @endphp

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 inset-inline-start-0 z-50 w-72 max-w-[85vw] overflow-y-auto border-e border-line p-4 transition-transform duration-300 lg:translate-x-0" :class="sidebar ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'" style="inset-inline-start: 0; background: var(--bg-2);" aria-label="منوی مدیریت">
        <div class="flex items-center justify-between gap-2 px-2 pb-4 mb-3 border-b border-line">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo-mark.svg') }}" alt="Nexora" class="h-9 w-9 rounded-xl">
                <span class="font-extrabold">پنل مدیریت</span>
            </a>
            <button type="button" class="btn btn-ghost btn-sm lg:hidden" @click="sidebar = false" aria-label="بستن منو"><x-icon name="close" class="w-5 h-5" /></button>
        </div>
        <nav class="space-y-4 pb-8">
            @foreach($groups as $group => $items)
                @php $visible = array_filter($items, fn ($i) => $user->hasPermission($i[3])); @endphp
                @if(count($visible))
                    <div>
                        <p class="px-3 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-muted opacity-70">{{ $group }}</p>
                        <div class="space-y-0.5">
                            @foreach($visible as [$route, $label, $icon, $perm])
                                <a href="{{ route($route) }}" class="sidebar-link {{ request()->routeIs(str_replace('.index', '.*', $route)) || request()->routeIs($route) ? 'is-active' : '' }}">
                                    <x-icon :name="$icon" class="w-4 h-4 shrink-0" />
                                    <span>{{ $label }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </nav>
    </aside>

    <div x-show="sidebar" x-cloak @click="sidebar = false" class="fixed inset-0 z-40 lg:hidden" style="background: rgba(0,0,0,.55); backdrop-filter: blur(3px);"></div>

    <div class="lg:ps-72 min-h-screen flex flex-col">
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 px-4 sm:px-6 border-b border-line" style="background: var(--header-bg); backdrop-filter: blur(16px);">
            <div class="flex items-center gap-2">
                <button type="button" class="btn btn-ghost btn-sm lg:hidden" @click="sidebar = true" aria-label="باز کردن منو"><x-icon name="menu" class="w-5 h-5" /></button>
                <a href="{{ route('home') }}" class="nav-link hidden sm:inline-flex items-center gap-1.5" target="_blank"><x-icon name="external" class="w-4 h-4" /> مشاهده سایت</a>
            </div>
            <div class="flex items-center gap-1.5">
                <a href="{{ route('dashboard.notifications') }}" class="btn btn-ghost btn-sm relative" aria-label="اعلان‌ها">
                    <x-icon name="bell" class="w-5 h-5" />
                    @if($unreadNotifications > 0)<span class="absolute -top-0.5 -end-0.5 flex h-4 min-w-4 items-center justify-center rounded-full px-1 text-[10px] font-bold" style="background: var(--primary); color: var(--on-primary);">{{ fa_num($unreadNotifications) }}</span>@endif
                </a>
                @include('partials.theme-switcher')
                <a href="{{ route('dashboard.profile') }}" class="btn btn-ghost btn-sm hidden sm:inline-flex gap-2">
                    <img src="{{ $user->avatar_url }}" alt="" class="h-7 w-7 rounded-full border border-line object-cover">
                    <span class="max-w-28 truncate text-xs">{{ $user->name }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-ghost btn-sm text-danger" aria-label="خروج"><x-icon name="logout" class="w-5 h-5" /></button>
                </form>
            </div>
        </header>

        <main id="main-content" class="flex-1 p-4 sm:p-6 lg:p-8 min-w-0">
            @yield('content')
        </main>

        <footer class="px-6 py-4 text-xs text-muted border-t border-line flex flex-wrap items-center justify-between gap-2">
            <span>پنل مدیریت Nexora</span>
            <span>نسخه ۱.۰ — طراحی Persian-first</span>
        </footer>
    </div>

    @include('partials.toasts')
    <style>[x-cloak]{display:none !important}</style>
    <script nonce="{{ $cspNonce ?? '' }}">document.documentElement.classList.remove('no-js');</script>
    @stack('scripts')
</body>
</html>
