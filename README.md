# Nexora — وب‌سایت و پلتفرم فروش محصولات دیجیتال و سخت‌افزاری

Nexora is a Persian-first (RTL) technology company website and commerce platform built with **Laravel 12**, **MySQL/MariaDB** (SQLite for local development and tests), **Blade + Alpine.js + Tailwind CSS 4 + Vite**. Production needs only PHP + MySQL — no Node, Redis or queue worker is required at runtime.

## What is included

- **Public website (RTL, Persian):** CMS-driven homepage, product catalog (software, hardware, hybrid, digital, service, custom, bundle), product detail with plans/variants/versions/FAQ/related products, about/services/contact pages, FAQ, blog, support center + knowledge base, feedback form, on-site service request (Yazd), request tracking, cart and checkout, 404/403/500/429/503 pages, sitemap.xml and robots.txt.
- **Three themes:** dark (default), light, and Nexora brand theme. Users can switch theme; the choice is saved in the browser (`localStorage.nexora-theme`). Tokens are centralised in `resources/css/app.css`.
- **CMS:** block-based pages (`pages` + `page_sections` + `page_revisions`) with add/reorder/hide/preview/revision restore, menus (header/footer), FAQ + categories, blog + categories/tags, knowledge base, banners, testimonials, media library, settings (general, contact, SEO, payment instructions, theme).
- **Commerce:** server-side price recalculation, carts for guests and users, discount codes, orders, invoices, shipments, returns, inventory movements, payment abstraction (`manual` always available, Zarinpal real REST v4 disabled by default), no order is marked paid without verified evidence.
- **Licensing & downloads:** license key generation, device activation limits, machine API (`/api/v1`) with hashed bearer tokens, private release files served only through an authorised controller, subscriptions.
- **Customer portal:** dashboard, orders, invoices, licenses and devices, downloads, subscriptions, tickets, service requests, notifications, wishlist, profile/addresses/password.
- **Admin panel:** Persian RTL dashboard with real data, products and catalog, orders/invoices/returns/inventory, licenses/subscriptions, users/roles/permissions (RBAC), tickets/feedback/messages/service requests, pages/menus/blog/FAQ/banners/testimonials/media, settings, audit log of all admin writes.
- **Security:** CSRF, rate limiting, RBAC + policies, ownership checks, HTML sanitizer for rich text, MIME/size validated uploads (SVG rejected), private storage for releases and ticket attachments with authorized download routes, internal support notes hidden from customers, encrypted license keys with hash lookup, scoped API tokens, explicit trusted proxies, security headers, honeypot fields.
- **Tests:** 176 feature tests (1415 assertions) covering public pages, auth and 2FA, RBAC, CMS, commerce, payment state machine, payment reconciliation/placeholder preservation, duplicate-payment handling, partial/full refund accounting and return state machine, inventory restocking, 2FA replay hardening, cart/download/idempotency integrity, CSP nonce, dashboard financial metrics, subscription/license synchronization, release channel and file validation, upload MIME spoofing, HTML sanitizer obfuscation, ticket assignment, backup failures and legacy migration upgrades. See [AUDIT-REPORT.md](AUDIT-REPORT.md) and [CHANGELOG.md](CHANGELOG.md) for the v0.2.2 final changes.
- **Administrator 2FA:** TOTP two-factor authentication with hashed one-time recovery codes, replay protection and encrypted secrets is available at `/admin/security`. Set `NEXORA_REQUIRE_ADMIN_2FA=true` after staff enroll to enforce it for the admin panel.

## Requirements

- PHP **8.2+** with extensions: `pdo_mysql` (or `pdo_sqlite`), `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`, `zip` (for backups), `bcmath`.
- MySQL 8 / MariaDB 10.6+ for production.
- Node.js 20+ only on the build machine (to run `npm run build` once). Not needed on the server.

## Quick start (local development)

`.env.example` is the **local HTTP** template (`APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://127.0.0.1:8000`, `SESSION_SECURE_COOKIE=false`). For a production server, start from `.env.production.example` instead (HTTPS, secure cookies, debug off).

```bash
cp .env.example .env
# Edit .env: set APP_KEY (or run: php artisan key:generate), and for local SQLite:
#   DB_CONNECTION=sqlite
#   DB_DATABASE=/absolute/path/to/database/database.sqlite
php artisan key:generate
touch database/database.sqlite   # only when using SQLite
php artisan migrate --seed --force
php artisan storage:link
php artisan nexora:admin you@example.com --name="مدیر"   # prints a generated password once
npm install && npm run build
php artisan serve --host=0.0.0.0 --port=8000
```

Then open `http://localhost:8000`. Admin panel: `/admin`. Customer portal: `/dashboard`.

> `php artisan nexora:admin` creates an administrator with `super_admin` role (use `--role=support_agent` etc. for other roles). Passwords are never stored in code or docs.

## Common commands

| Command | Purpose |
| --- | --- |
| `php artisan migrate --seed --force` | Build database schema and editable placeholder content |
| `php artisan nexora:admin {email} [--name=] [--password=] [--role=super_admin]` | Create or promote an administrator |
| `php artisan nexora:backup [--keep=14]` | Verified backup of database + storage to `storage/app/backups/*.zip` (fails on incomplete DB backup) |
| `php artisan nexora:expire` | Expire due subscriptions/licenses, release abandoned stock/discount reservations and reconcile verified payments awaiting settlement |
| `php artisan nexora:encrypt-licenses [--dry-run]` | Encrypt legacy plaintext license keys and backfill lookup hashes |
| `php artisan nexora:doctor` | Check production configuration for dangerous settings without printing secrets |
| `php artisan test` | Run feature tests (SQLite in-memory) |
| `npm run build` | Production CSS/JS assets in `public/build` |
| `php artisan schedule:work` (local) / cron `schedule:run` (production) | Every-15-minute expiry/reconciliation and daily backup + pruning |

## Project structure

```
app/
  Console/Commands/       nexora:admin, nexora:backup, nexora:expire, nexora:doctor, nexora:encrypt-licenses
  Http/Controllers/       Public, Customer, Admin, Auth, Api
  Http/Middleware/        EnsurePermission, EnsureActiveUser, SecurityHeaders, VerifyApiToken
  Models/                 Eloquent models (money = integer Toman)
  Policies/               Order, Ticket, License, ServiceRequest
  Services/               Cart, Order, License, PaymentManager, SmsManager, Media, HtmlSanitizer, Settings, AuditLogger
  Support/                helpers.php, Jalali, SectionSchema
config/nexora.php         Domain configuration (product types, price types, statuses, upload limits, payments)
database/migrations/      11 domain migration files including hardening migrations (+ Laravel defaults)
database/seeders/         Roles/permissions, settings, products, content, menus (all editable placeholders)
resources/
  css/app.css             Design tokens, 3 themes, components
  js/app.js               Alpine stores (theme, toast, menus), reveal, richtext toolbar
  views/                  layouts, partials, sections, pages, customer, admin, components
routes/web.php, api.php   Web and machine API routes
tests/Feature/            Feature tests
docs/architecture/        Architecture decision records and notes
```

## Defaults and placeholders

- **Payments** are disabled by default (`PAYMENT_ONLINE_ENABLED=false`, default gateway `manual`). Orders stay unpaid until an administrator records a verified payment with a reference. See [docs/architecture/payments.md](docs/architecture/payments.md).
- **SMS** is disabled by default (`SMS_ENABLED=false`); the only driver is `log`.
- **Contact details** (phone, email, address, social links) are intentionally empty in seed data and are not shown on the site until filled in *Admin → Settings → Contact*.
- **Testimonials** are not seeded; the homepage testimonials section stays hidden until real published testimonials are added.
- **Products and prices** in seed data are editable placeholders. No fabricated statistics, testimonials or clients are included.
- Content is Persian and RTL. Numbers in user-facing text use Persian digits via `fa_num()`; dates use Jalali via `jalali()` (`Asia/Tehran`).

## Documentation

- [DEPLOYMENT.md](DEPLOYMENT.md) — deploy on standard PHP/MySQL hosting (cPanel, DirectAdmin, etc.)
- [SECURITY.md](SECURITY.md) — security controls, payment integrity, reporting
- [DATABASE.md](DATABASE.md) — schema overview and conventions
- [TESTING.md](TESTING.md) — how to run tests and what was verified
- [BACKUP-RESTORE.md](BACKUP-RESTORE.md) — backup and restore procedure
- [CHANGELOG.md](CHANGELOG.md) — release notes
- [TODO.md](TODO.md) — delivery checklist and known limits
- [AUDIT-REPORT.md](AUDIT-REPORT.md) — v0.2.2 independent audit findings, fixes and verification
- [RELEASE.md](RELEASE.md) — source and production ZIP release packages
- [docs/architecture/](docs/architecture/) — CMS, commerce, licensing, payments, API, themes
- [AGENTS.md](AGENTS.md) — conventions for developers and coding agents
