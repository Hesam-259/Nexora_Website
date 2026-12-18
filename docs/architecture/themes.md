# Themes, design tokens and RTL

## Three themes

`data-theme` on `<html>` selects the token set in `resources/css/app.css`:

| Value | Title in UI | Description |
| --- | --- | --- |
| `dark` | تیره | Default. Deep navy/black surfaces, violet-to-cyan accents, glass panels. |
| `light` | روشن | High-contrast light surfaces with the same accent palette. |
| `nexora` | نکسورا (برند) | Brand theme with its own surface/primary balance. |

- Tokens are CSS custom properties defined per theme (`--bg`, `--bg-2`, `--surface`, `--surface-2`, `--text`, `--muted`, `--border`, `--primary`, `--primary-2`, `--on-primary`, `--header-bg`, etc.) and mapped to Tailwind v4 utilities with `@theme inline` (`bg-surface`, `text-muted`, `border-line`, `bg-primary`, ...). Blade templates use these utilities/tokens rather than raw hex values.
- **Persistence:** the switcher (Alpine component in `partials/theme-switcher.blade.php`) writes the choice to `localStorage['nexora-theme']`. A tiny inline script in `partials/head.blade.php` reads it before first paint and sets `data-theme`; if nothing/invalid is stored it uses the default from settings (`theme.default`, fallback `config('nexora.default_theme')`). No flash of the wrong theme.
- The header theme switcher cycles dark → light → nexora (or shows the three options), updates `data-theme`, `color-scheme` and the button label/icon.
- Admin → Settings → Theme (and the default-theme field in General) changes the default for visitors with no stored choice. `theme.default` is written to both the `theme` group and the default field used by settings.

## RTL foundations

- `<html lang="fa" dir="rtl">` on the public and admin layouts (auth layout also RTL).
- Layout uses CSS logical properties (`margin-inline-start`, `padding-inline-end`, `inset-inline-start`, `border-inline-end`, `text-align: start`) and Tailwind logical utilities (`ms-*`, `me-*`, `ps-*`, `pe-*`, `start-*`, `end-*`) so components mirror correctly.
- Latin data — emails, URLs, phone numbers, SKUs, license keys, order/invoice numbers, API tokens — is wrapped in `<bdi dir="ltr">` or has `dir="ltr"` so bidi text does not reorder.
- Directions and icons: buttons with arrows use proper RTL direction (e.g. "مشاهده محصولات ←").
- Typography: Vazirmatn Variable is self-hosted from `public/fonts/Vazirmatn-Variable.woff2` with `@font-face` (`font-display: swap`, variable weight 100–900) and preloaded in `partials/head.blade.php`. No external font CDN.
- Numbers: user-facing counts, IDs and prices use Persian digits through `fa_num()`; money uses `toman()` (grouped digits + «تومان»); dates use `jalali()` / `jalali_datetime()` in `Asia/Tehran`.

## Components and layout

- `resources/views/components/`: `icon` (inline SVG set: navigation, commerce, support, media icons), `product-card`, `faq-list`, `pagination`.
- `layouts/public.blade.php`: skip link, announcement bar, sticky header (CMS header menu, theme switcher, cart button with count, login/register or dashboard link, mobile Alpine menu), `@yield('content')`, CMS footer (footer menus, contact info only when set, social links when set), toasts, scripts.
- `layouts/customer.blade.php`: sidebar navigation with icons and active states, notification bell, theme switcher, profile/logout.
- `layouts/admin.blade.php`: permission-filtered sidebar grouped into عمومی / فروش و سفارش‌ها / کاتالوگ / پشتیبانی / محتوای سایت / کاربران / سیستم, header with view-site link, notifications, theme switcher, profile, logout; `noindex,nofollow`.
- `layouts/auth.blade.php`: split/branded card layout for login, register, forgot/reset password.
- `resources/css/app.css` also defines component classes: `.btn` variants (`primary`, `secondary`, `ghost`), `.btn-xs/sm`, `.card`, `.card-glass`, `.card-hover`, `.input`, `.label`, `.badge-*`, `.alert-*`, `.table`, `.responsive-stack` helpers, `.prose-fa`, `.empty-state`, `.divider`, `.sidebar-link`, `.nav-link`, `.skip-link`, `.reveal` animation utilities, and `@media (prefers-reduced-motion: reduce)` fallbacks.
- `resources/js/app.js`: Alpine plugins/stores — `theme`, `toast`, mobile menu, scroll progress bar, `.reveal` IntersectionObserver, rich-text toolbar helper for `textarea[data-richtext]` (bold/italic/headings/lists/link insertion), copy-to-clipboard for `[data-copy]`.

## Performance and accessibility notes

- Vite builds one CSS and one JS bundle into `public/build` with content hashes; `@vite` emits them in `partials/head.blade.php`. Production requires no Node.
- Images use `loading="lazy"` where below the fold, alt text from media metadata or product name, and placeholder SVGs for missing product images and avatars.
- Focus-visible outlines, skip link, semantic landmarks (`header`, `nav`, `main#main-content`, `footer`), aria labels on icon buttons, `aria-expanded`/`aria-controls` on mobile menu toggles, and live-region toasts.
- `SecurityHeaders` CSP allows `'unsafe-inline'` scripts/styles because Alpine and the theme bootstrap rely on them; see SECURITY.md for the trade-off.
- `ASSET_URL` should be empty on normal deployments so asset URLs follow the site's scheme/host. In this workspace's proxy preview, `.env` sets `ASSET_URL=/` so assets load root-relative through the tunnel.
