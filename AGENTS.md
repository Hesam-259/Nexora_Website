# AGENTS.md — Nexora project rules

## Project
Nexora is a Persian-first (RTL) technology company website and commerce platform.
Stack: Laravel 12 (PHP >= 8.2), MySQL 8 / MariaDB 10.6+ (SQLite allowed for local dev and tests),
Blade + Alpine.js + Tailwind CSS 4 + Vite. No Node runtime in production.

## Architecture
- `app/Models` — Eloquent models. Money is stored as integer **Toman** (`price`, `total`, ...). Never floats.
- `app/Services` — business logic: `CartService`, `OrderService`, `LicenseService`, `PaymentManager`
  (providers under `app/Services/Payments`), `SmsManager` (`app/Services/Sms`), `AuditLogger`,
  `HtmlSanitizer`, `SettingsRepository`, `MediaService`.
- `app/Http/Controllers/Public` — public website. `app/Http/Controllers/Customer` — customer portal.
  `app/Http/Controllers/Admin` — admin panel. `app/Http/Controllers/Api` — machine API (v1).
- `app/Http/Middleware` — `EnsurePermission` (`permission:slug`), `AdminOnly`, `SecurityHeaders`.
- `app/Policies` — ownership and role checks. Never rely on hidden buttons for security.
- `resources/views/layouts` — `public`, `customer`, `admin`. `resources/views/components` — UI kit.
- CMS: `pages` + `page_sections` (JSON `content`), `page_revisions`. Homepage is the page with slug `home`.
  Section types are rendered by `resources/views/sections/{type}.blade.php`.
- Settings: `settings` table via `SettingsRepository` (`setting('key', $default)` helper).

## Conventions
- All user-facing text is Persian. Code, comments and docs are English.
- Use logical CSS properties (`margin-inline-start`, `inset-inline-end`, ...). Do not hardcode `left/right`
  for layout. Use `dir="ltr"` / `<bdi>` for emails, URLs, license keys, SKUs and phone numbers.
- Use design tokens (`bg-surface`, `text-muted`, `border-line`, `bg-primary`, ...) — never raw hex in Blade.
- Themes: `data-theme="dark|light|nexora"` on `<html>`, stored in `localStorage.nexora-theme`.
- Routes: public names `home`, `products.*`, `blog.*`, ...; admin routes prefixed `admin.` and `admin/`.
- Validation always in Form Requests or `$request->validate()`; output always escaped with `{{ }}`.
  Rich text from CMS is sanitized by `HtmlSanitizer` before storage and rendered with `{!! !!}`.
- Money formatting: `toman($amount)` helper. Dates: `jalali($date)` helper (Tehran timezone).
- Every admin write action calls `AuditLogger::log(...)`.

## Security requirements
- Passwords hashed (bcrypt). Login and sensitive forms rate limited.
- CSRF on all web POST/PUT/DELETE. API uses bearer tokens hashed in `api_tokens`.
- Uploads: validate MIME + extension + max size (see `config/nexora.php`). Public media in
  `storage/app/public/media` (served via `public/storage`), software releases in `storage/app/private/releases`
  and only served through an authorized controller.
- Never mark an order paid without verified payment evidence. Online gateways are disabled by default.
- Never store secrets in code or docs. Integration credentials live in `.env` / settings (encrypted).
- Products and users are soft-deleted; never add cascading hard deletes that could erase licenses, subscriptions, orders, invoices, payments or refunds.
- Stock changes go through `InventoryService` (locks + reservations). Refund transitions go through `RefundService` (persisted refund record). Order state changes go through `OrderService::transition()`.
- Internal ticket notes (`ticket_messages.is_internal_note`) must be excluded at the query level for customers. Ticket/feedback attachments are private and only served through authorized download routes.
- API routes must declare the ability required by `api.token:<ability>`; empty token abilities never mean unrestricted.
- License keys are encrypted at rest and looked up by `license_key_hash`; never log or put keys/tokens in query strings.
- No fabricated testimonials, statistics, contact details or legal text. Placeholders are clearly editable.

## Commands (local VM uses static PHP at `~/.local/php/php`)
- `php artisan migrate --seed` — build database and seed editable content.
- `php artisan nexora:admin {email} {--name=} {--password=}` — create/promote an administrator securely.
- `php artisan nexora:expire` — expire subscriptions/licenses and release abandoned stock reservations (scheduled every 15 minutes).
- `php artisan nexora:doctor` — production readiness check; reports dangerous settings without printing secrets.
- `npm run build` — production assets. `npm run dev` — Vite dev server.
- `php artisan test` — run the test suite (SQLite in-memory).
- `php artisan nexora:backup` — verified database + storage backup archive; fails when DB dump is incomplete (see BACKUP-RESTORE.md).
- `scripts/build-release.sh <version>` — build source and production ZIPs locally.

## Rules for agents
- Do not edit `vendor/` or `node_modules/`.
- Do not commit `.env`, keys, or uploaded private files.
- Keep migrations MySQL-compatible (avoid SQLite-only SQL). Index foreign keys and filter columns.
- Update `TODO.md` only after verifying a task.
