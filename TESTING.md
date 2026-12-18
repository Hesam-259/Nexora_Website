# Testing — Nexora

## Running the automated tests

```bash
export PATH="$HOME/.local/php:$PATH"   # development VM only
php artisan test
```

- Runner: PHPUnit via `php artisan test`.
- Environment: `phpunit.xml` sets `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, array cache/session/mail. Each test class uses `RefreshDatabase` and seeds roles, settings, products, content and menus with `$this->seed()`.
- No external services are needed: payments and SMS are disabled, mail is the `array` mailer, files use `Storage::fake('local')`.

Last recorded local runs (v0.2.0-rc.2): **69 passed, 388 assertions** on SQLite in-memory and on MariaDB 10.11.11. GitHub Actions CI (SQLite + MySQL 8) passed on commit `8a1bb50`. `vendor/bin/pint --test`, `composer validate --strict`, `composer audit`, `npm run build` and `npm audit` also pass locally. `phpunit.xml` contains a fixed test-only `APP_KEY` so CI can run without a `.env` file.

## What is covered

| File | Coverage |
| --- | --- |
| `tests/Feature/PublicSiteTest.php` | Core public pages 200 (home, products, about, services, contact, FAQ, blog, support, feedback, on-site service, track, cart, login, register, forgot password, sitemap, robots), product detail, blog detail, unknown product 404, API health, RTL/Persian layout markers |
| `tests/Feature/AuthTest.php` | Registration creates a non-staff user (hashed password, no admin access), login success/failure, suspended user blocked, guest redirects, logout |
| `tests/Feature/AdminAccessTest.php` | Customer forbidden from `/admin`, role permissions enforced (support agent allowed tickets but forbidden settings/pages), all core admin pages open for super admin, page create + section add/edit + revision save/restore, system page delete blocked, simple CRUD with HTML sanitisation, settings update + audit log, product update, role/permission integrity |
| `tests/Feature/CommerceTest.php` | Server-side cart price (tampering ignored), unpurchasable product rejected, checkout creates unpaid order + issued invoice + pending payment + no license, `markPaid` rejects empty reference, verified payment issues license, double payment rejected, admin mark-paid route validation and effect, free order auto-paid and fulfilled, customer cannot view another customer's order, percentage discount applied server-side and persisted on order |
| `tests/Feature/LicenseApiTest.php` | Bearer token required (401), validate valid/invalid, product mismatch, revoked/expired licenses, activation idempotence, device limit (422), deactivate frees a slot, latest-version endpoint requires a matching valid license |
| `tests/Feature/SupportFlowTest.php` | Contact message stored + staff notified, honeypot spam discarded, guest feedback with tracking code, feedback validation, on-site service request + event + thanks page, ticket create, isolation between customers (403), owner reply, staff reply changes status and notifies, internal notes, profile and address update |
| `tests/Feature/DownloadSecurityTest.php` | Guest redirected to login, customer without license 403, active license downloads with attachment header and increments counter, other customer 403, expired subscription 403, free product downloadable by any customer |
| `tests/Feature/TicketPrivacyTest.php` | Internal notes hidden from customers, visible to staff, customer cannot set internal flag, attachment download authorization for customer/admin and internal attachment denial |
| `tests/Feature/DataProtectionTest.php` | Product soft delete/restore preserves licenses/orders, user soft delete/anonymization preserves financial records, scheduled/draft pages and products hidden, SVG rejection, release extension restriction + checksum, audit logs hide full license keys, tracking privacy |
| `tests/Feature/InventoryAndRefundTest.php` | Variant reservation/commit, overselling prevention, order state machine, movement before/after values, license count matches quantity, discount reservation/release/consumption, refund record + entitlement revocation, subscription/license sync and expiry, shipping configuration and digital bundles |
| `tests/Feature/BackupCommandTest.php` | Backup fails when SQLite database is missing, successful archive contains a non-empty database entry |
| `tests/Feature/DoctorCommandTest.php` | Dangerous production settings are reported as errors without exposing secrets |

## Manual and visual checks performed

- `php artisan migrate:fresh --seed --force` on SQLite — passed.
- `php artisan route:list` — 233 routes load without errors.
- `npm run build` — production CSS/JS build succeeds (Vite 7).
- Local HTTP smoke test with `php artisan serve`: public pages, login, customer dashboard sub-pages, and all main admin pages (products, orders, returns, inventory, licenses, subscriptions, users, roles, tickets, feedback, messages, service requests, pages, menus, media, settings, audit, simple CRUD sections) returned 200 after sign-in with a super admin user.
- Browser check of the homepage in the full browser at desktop width: page renders in RTL with Vazirmatn font, dark theme applied, no horizontal overflow; CSS/JS loaded. Mobile width and theme switching were **not** exercised in the browser in the final run.

## Not verified (honest limitations)

- **MySQL runtime:** verified in two ways: a local MariaDB 10.11.11 server (migrate/seed, rollback one step, migrate, full PHPUnit suite: 69 passed / 388 assertions) and the GitHub Actions MySQL 8 service job (passed on commit `8a1bb50`).
- **Browser QA:** the Playwright script in `tests/Browser/qa.mjs` and `.github/workflows/browser-qa.yml` ran successfully in GitHub Actions on commit `8a1bb50` (public pages, theme switch, 390px overflow check, console/network error capture). Its screenshots are an Actions artifact; they were not manually reviewed in this VM, and admin screens plus every listed viewport still need manual visual review.
- **Real payment gateway:** no Zarinpal merchant account/credentials were available. `ZarinpalGateway` implements the documented REST v4 request/verify calls and is unit-covered only indirectly (disabled paths); a live/sandbox payment has not been completed.
- **SMS/email delivery:** SMS has only a `log` driver and is disabled; real SMTP delivery was not tested.
- **File uploads through the browser:** media library, product images, ticket attachments and release files were verified by code paths and tests (Storage::fake for downloads), not by uploading large files in a browser.
- **Visual review:** only the homepage was visually inspected in the browser. Other pages were verified by HTTP status and HTML rendering tests, not by visual review across screen sizes and all three themes.
- **Backups on MySQL:** `nexora:backup` was not run with `mysqldump` (not present in the VM); SQLite archiving and rotation logic is implemented but the MySQL path depends on `exec()` and `mysqldump` being available on the host.

## Adding tests

- Extend `Tests\TestCase` helpers: `$this->makeUser('role')` (uses seeded roles) and `$this->makeProduct([...])`.
- Use `$this->seed()` in `setUp()` for tests that render public pages or need roles/settings.
- Prefer assertions on database state and HTTP status; avoid asserting on placeholder seed content text that editors may change.
