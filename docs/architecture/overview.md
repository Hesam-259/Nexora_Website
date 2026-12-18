# Architecture overview

## Goals

- Persian-first, RTL, self-contained Laravel application that runs on ordinary PHP/MySQL hosting.
- One codebase for the public site, customer portal, admin panel and machine API.
- No runtime dependency on Node, Redis or background workers; optional scheduler cron only for backups/pruning.
- Honest commerce: nothing is shown as paid, delivered or reviewed without real, verifiable state.

## Layers

```
routes/web.php ──► Middleware (SecurityHeaders, auth, active, permission:slug) ──► Controllers
routes/api.php ──► throttle + api.token (hashed bearer) ──► Api\LicenseApiController

Controllers (Public / Customer / Admin / Auth / Api)
   ├── Services: CartService, OrderService, LicenseService, PaymentManager, SmsManager,
   │             MediaService, HtmlSanitizer, SettingsRepository, AuditLogger
   ├── Models (Eloquent) ──► MySQL / SQLite
   └── Views (Blade + Alpine.js + Tailwind tokens) ──► public/build (Vite)
```

- **Public controllers** (`App\Http\Controllers\Public`) render the website, handle cart/checkout/payment callbacks and forms. `HomeController` renders the CMS page with slug `home` through `pages.render-sections` (each `PageSection` type maps to `resources/views/sections/{type}.blade.php`).
- **Customer controllers** (`...\Customer`) require `auth` + `active`; every record access is checked with a policy and/or ownership check.
- **Admin controllers** (`...\Admin`) live under `/admin` and require `permission:admin.access` plus per-action permissions (`products.manage`, `orders.view`, `content.manage`, ...). Simple content models share `SimpleCrudController` + `admin/simple/{index,form}` views.
- **API** (`App\Http\Controllers\Api`) is stateless, token-protected with `api.token` and returns JSON.

## Cross-cutting

- **`AppServiceProvider`** registers policies, a `layouts.*` view composer (menus, banners, cart count, unread notifications, unread message counts), paginator view and helpers loading.
- **`App\Support\helpers.php`** — `setting()`, `toman()`, `fa_num()`, `en_num()`, `jalali()`, `jalali_datetime()`, `page_title()`, and related formatting helpers. Jalali conversion is implemented locally in `App\Support\Jalali`.
- **Money** is integer Toman everywhere; formatting helpers only add separators and the «تومان» suffix.
- **Uploads:** public media on the `public` disk via `MediaService` (validated MIME/size, UUID names); release files on the configurable `local` (private) disk.
- **Auditing:** admin write actions call `AuditLogger::log($action, $description, $subject?)`, storing action, description, subject morph, user id, IP and user agent.
- **Notifications:** `UserNotification::send($userId, $title, $body, $url, $type)` inserts in-app notifications shown in the header bell, dashboard and `/dashboard/notifications`.
- **Themes:** tokens and three `data-theme` variants live in `resources/css/app.css`; a tiny inline script in `partials/head.blade.php` sets the theme before first paint to avoid flashing; Alpine's `theme` store handles switching and persistence.

## Directory map

- `app/Console/Commands` — `CreateAdminCommand` (`nexora:admin`), `BackupCommand` (`nexora:backup`).
- `app/Http/Middleware` — `SecurityHeaders` (global), `EnsurePermission` (`permission`), `EnsureActiveUser` (`active`), `VerifyApiToken` (`api.token`).
- `app/Policies` — `OrderPolicy`, `TicketPolicy`, `LicensePolicy`, `ServiceRequestPolicy`.
- `app/Services` — business logic (see service-specific docs in this folder).
- `app/Support` — helpers, `Jalali`, `SectionSchema`.
- `config/nexora.php` — product types, price types, billing intervals, statuses, upload limits, payment/SMS settings.
- `resources/views` — `layouts/{public,customer,admin,auth}`, `partials`, `sections`, `components`, `pages`, `products`, `customer`, `admin`, etc.
- `database/seeders` — `RolePermissionSeeder`, `SettingsSeeder`, `ProductSeeder`, `ContentSeeder`, `MenuSeeder`, `DatabaseSeeder`.

## Request lifecycle highlights

- Every response passes `SecurityHeaders` (CSP, nosniff, frame options, referrer policy, HSTS on HTTPS).
- CSRF verification applies to all web mutating routes; machine API uses bearer tokens instead.
- Validation always happens in controllers via `$request->validate()` with Persian attribute names; failures redirect back with errors (or JSON for API/AJAX).
- Unauthenticated admin access redirects to `/login`; authenticated users without the required permission receive 403 (rendered by `errors/403`).
- Payment callbacks hit `/payments/callback/{gateway}/{order}`; only enabled gateways are processed, and an order becomes paid only after a verified gateway response.

See also: [cms.md](cms.md), [commerce.md](commerce.md), [licensing.md](licensing.md), [payments.md](payments.md), [api.md](api.md), [themes.md](themes.md).
