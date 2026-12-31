# Security — Nexora

## Reporting a vulnerability

Send a private message to the site owner (contact details are configured in Admin → Settings → Contact once available). Do not open public issues for security problems. Please include steps to reproduce and the affected URL.

## Security controls implemented

### Authentication and sessions
- Passwords hashed with bcrypt (`BCRYPT_ROUNDS=12` in production; Laravel default cast `hashed`).
- Login form rate-limited (`throttle:20,1` on the route + 5 failed attempts per email+IP lockout via `RateLimiter` in `LoginController`).
- Registration, password reset, contact, feedback, on-site service, tickets, checkout, downloads and API are individually rate-limited.
- Suspended users (`status != active`) cannot log in and are logged out by the `active` middleware on the next request.
- Session ID regenerated on login; session invalidated on logout; password change/reset invalidates other/all sessions, rotates remember tokens and revokes API tokens.
- Administrator TOTP two-factor authentication is available at `/admin/security` with encrypted secret storage, hashed one-time recovery codes, replay protection and a login challenge. Passwords alone never complete login for an enrolled administrator.
- `SESSION_SECURE_COOKIE` must be `true` in production behind HTTPS; `config/session.php` defaults it to true when `APP_URL` starts with `https://`, and `.env.production.example` ships `SESSION_SECURE_COOKIE=true`. The `.env.example` template is local-HTTP only (`APP_ENV=local`, `SESSION_SECURE_COOKIE=false`).
- Password reset uses signed tokens with expiry and throttled endpoints.

### Authorization
- Role-based access control: `roles`, `permissions`, `role_user`, `permission_role`; `User::hasPermission()` is the single check, `super_admin` bypasses. Middleware `permission:slug` guards every admin route; `admin.access` is required for the whole `/admin` panel.
- Policies registered in `AppServiceProvider`: `OrderPolicy`, `TicketPolicy`, `LicensePolicy`, `ServiceRequestPolicy` enforce ownership. Controllers call `$this->authorize(...)` and also verify ownership on customer routes; admin pages check permissions inside controllers as a second layer.
- Hidden buttons are never the only control: every write route re-checks permission/ownership.
- Customer data isolation is covered by tests (orders, tickets, downloads, licenses).

### Payments
- Online payments are **disabled by default** (`PAYMENT_ONLINE_ENABLED=false`). Default gateway `manual` never charges automatically.
- An order is marked paid only by:
  1. `ZarinpalGateway::verify()` after a successful server-side verify call with the authority returned by the gateway, followed by `OrderService::settleVerifiedPayment()` committing the order transaction, or
  2. an administrator using "ثبت پرداخت تأییدشده", which requires a non-empty payment reference.
- Gateway verification is stored separately as `payments.status=verified_pending_settlement`; success is shown only after settlement commits and promotes the same canonical payment row to `verified`. If settlement fails, evidence is kept, the error is recorded in `settlement_error`, and the callback or `nexora:expire` can retry. Cancelled or unpayable orders are flagged for manual review and never silently paid.
- Provider references are unique per provider; historical duplicates are retained as `status=duplicate` by a reconciliation migration.
- Free orders (total = 0) are auto-paid and fulfilled immediately.
- Credentials (`ZARINPAL_MERCHANT_ID`, SMS keys, SMTP) live only in `.env`, never in the database, code or admin panel.

### Input, output, uploads
- All input validated with `$request->validate()`; outputs escaped with `{{ }}`.
- CMS rich text is sanitized by `HtmlSanitizer` (allowlist of tags/attributes, removes scripts, event handlers, `javascript:` URLs) before storage; rendered only with `{!! !!}` after sanitising.
- Uploads validated by MIME + extension + size (`config/nexora.php`): images JPG/PNG/WebP/GIF (SVG rejected) up to 4 MB, documents up to 10 MB, ticket/feedback attachments up to 8 MB (3 files). Stored with UUID file names under `storage/app/public`.
- Software releases are stored on the private `local` disk (`storage/app/private/releases`) and served only via `DownloadController` after authorization; an access test covers guest redirect, no-license 403, expired/revoked 403, and free product access.
- Media library delete removes the file from disk.
- Honeypot `website` field on contact, feedback and on-site service forms silently discards bots.

### Machine API
- `/api/v1/*` requires a bearer token. Only the SHA-256 hash is stored in `api_tokens`; plain tokens are never persisted.
- Tokens can expire (`expires_at`) and carry abilities; middleware updates `last_used_at`.
- API routes are throttled (`60/min` per client; `api.token` middleware returns JSON 401/403).

### Headers and CSRF
- CSRF protection on all web POST/PUT/PATCH/DELETE routes via Laravel's `VerifyCsrfToken`.
- `SecurityHeaders` middleware adds `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `X-XSS-Protection: 0`, `Content-Security-Policy` and HSTS on HTTPS.
- Current CSP: `default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self' 'nonce-<per-response>' 'unsafe-eval'; font-src 'self' data:; connect-src 'self'; object-src 'none'; frame-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'`.
  Every inline script (theme bootstrap, toasts, JSON-LD) and Vite script tag carries the per-response nonce; inline event handlers (`onsubmit`/`onclick`) were replaced by delegated `data-confirm` handling. Script `'unsafe-inline'` is removed. `'unsafe-eval'` remains required by the standard Alpine.js build and style `'unsafe-inline'` for dynamic style attributes.
- Admin panel sends `noindex,nofollow`.

### Audit and privacy
- Every admin write action calls `AuditLogger::log()` (action, description, subject, user id, IP, user agent). The log is visible at `/admin/audit` to users with `audit.view`.
- `.env`, private releases, SQLite files and logs are git-ignored; logs are not web-accessible.
- Customer license keys, API tokens and payment references are only visible to the owning customer and authorised staff.

## Operational recommendations

- Set `APP_DEBUG=false` in production (default in `.env.production.example`).
- Use HTTPS everywhere and `SESSION_SECURE_COOKIE=true`.
- Rotate the admin password and any API tokens after setup; delete staff accounts that leave.
- Restrict `admin.access` to trusted staff; `super_admin` has all permissions.
- Keep PHP, MySQL and Composer dependencies patched (`composer update` in a staging copy, then deploy).
- Review `/admin/audit` regularly and keep off-site backups.
- Before enabling Zarinpal, test in sandbox and verify the callback URL in the merchant panel.

## v0.2.0-rc.1 hardening notes

- Customer ticket queries exclude `is_internal_note = 1` at the database level. Customers cannot set internal flags, and internal-note attachments return 404 through customer attachment routes.
- Ticket attachments are stored on the private `local` disk and served only through authorized routes (`dashboard.tickets.attachment`, `admin.tickets.attachment`).
- Products and users use soft deletes. Deleting a product archives/unpublishes it and keeps licenses, subscriptions and order history. Deleting a user anonymizes personal fields, revokes tokens/sessions and keeps financial and license history.
- Refunds require a persisted `refunds` record with amount, reference, confirming staff id and timestamp. Digital entitlements are revoked on refund.
- License keys are encrypted at rest (`enc:` + Laravel encryption) and looked up by SHA-256 hash. Audit logs mask full keys.
- API tokens: every protected route declares an ability; empty or null abilities are denied; expired/revoked tokens return 401. Tokens are managed in Admin → API keys; the plaintext value is shown once.
- `TRUSTED_PROXIES` accepts explicit IPs/CIDRs only; wildcard is ignored and no proxy is trusted by default.
- SVG uploads are rejected. Release uploads are restricted to `RELEASE_ALLOWED_EXTENSIONS` and stored on the private disk with a SHA-256 checksum.
- Public tracking pages show status/type/date only and no longer expose customer name, phone, quotes, appointments or internal history.
- CSP uses a per-response nonce for scripts, adds `object-src 'none'` and `frame-src 'self'`, and no longer allows script `'unsafe-inline'` (inline scripts carry the nonce; inline handlers were removed). `'unsafe-eval'` still remains for the standard Alpine.js build and style `'unsafe-inline'` for dynamic styles; removing those requires a CSP build of Alpine.js and style refactoring.
- Backup archives use unique filenames and mode `0640`; archive/checksum verification and restore on a disposable target were verified for SQLite.
- Password change/reset invalidates other/all sessions, rotates remember tokens and revokes API tokens.
- `nexora:doctor` reports dangerous production settings without printing secrets.

## v0.2.2 production-readiness audit hardening

- Payment state and fulfillment state are separate: partial refunds no longer block shipping or further valid returns; full refunds are terminal. Duplicate successful gateway payments become terminal `duplicate_charge` (never silently discarded) with an admin resolution workflow; verified payments for cancelled/not-payable orders become `manual_review`.
- Gateway initiation is idempotent and locked per order; verification locks the payment row, validates authority/order/amount/currency and runs settlement in a transaction.
- Admin 2FA disable consumes the TOTP timestep atomically (enrollment, login and disable codes are single-use); recovery codes remain single-use. Optional `NEXORA_REQUIRE_ADMIN_2FA=true` enforces a second factor for admin routes after staff enroll; disabled by default to avoid lockout and reported as a `nexora:doctor` warning.
- Downloads require a digital product type (`software`, `digital`, `hybrid`, `bundle`) before free/entitlement logic; free physical products cannot receive software downloads. Future-dated, fileless, missing-file, deprecated and unsafe-path releases are denied; the latest-version API supports an explicit `stable`/`beta` channel and no longer echoes the plaintext license key.
- Uploads validate detected MIME against an explicit extension map, reject active/executable content and SVG, derive server-side extensions from detected MIME and remove orphaned files if database persistence fails. `HtmlSanitizer` strips control characters/whitespace, decodes entities and rejects obfuscated dangerous URL schemes.
- Ticket assignment is restricted to active eligible staff. Return restocking requires an explicit authorized `restock` confirmation and is idempotent (`return_requests.restocked_at` + inventory movement reference).
- CI `nexora:doctor` is blocking (no `|| true`) and runs with a production-like environment. `.env.example` is HTTP-safe for local development; production security defaults are in `.env.production.example`.

## Known limitations / not verified

- No real Zarinpal merchant account or SMS provider was available; Zarinpal code follows the documented REST v4 flow but has not completed a live payment. Do not enable online payments without a sandbox/live test.
- Two-factor authentication for administrators is implemented (TOTP, recovery codes, replay protection, encrypted secrets) and covered by tests; customer self-service 2FA is not required for the panel.
- Optional email verification is not implemented; accounts are not blocked on unverified email. Do not claim verification emails are delivered until SMTP is configured and the workflow is enabled.
- `mysqldump`-based backup depends on `proc_open()` and a `mysqldump` binary on the host; on locked-down shared hosting use the host's backup tool. Passwords are passed via environment variables, not argv.
- Legacy plaintext license keys remain readable for compatibility and are encrypted on next save. Run `php artisan nexora:encrypt-licenses --dry-run` then `php artisan nexora:encrypt-licenses` on production after taking a backup.
- Local v0.2.2 verification ran on SQLite (176 tests / 1415 assertions, fresh migrate/seed, rollback/re-migrate, backup/restore, cache and route checks). MySQL 8.0 and MariaDB 10.11 plus Playwright browser QA are executed in GitHub Actions CI on the v0.2.2 PR/merge commit.
- The Playwright browser QA workflow runs on the v0.2.2 PR/merge commit. The local VM has no browser runtime, so UI changes in this release (dashboard, order/return/subscription views) are covered by HTTP/view regression tests and CI browser QA, not by local visual review.
- Dependency advisories were resolved in `composer.lock` (egulias/email-validator 4.0.7, league/commonmark 2.12.1, nesbot/carbon 3.17.0, nette/utils 4.1.7); run `composer audit` after future updates.
