# Security — Nexora

## Reporting a vulnerability

Send a private message to the site owner (contact details are configured in Admin → Settings → Contact once available). Do not open public issues for security problems. Please include steps to reproduce and the affected URL.

## Security controls implemented

### Authentication and sessions
- Passwords hashed with bcrypt (`BCRYPT_ROUNDS=12` in production; Laravel default cast `hashed`).
- Login form rate-limited (`throttle:20,1` on the route + 5 failed attempts per email+IP lockout via `RateLimiter` in `LoginController`).
- Registration, password reset, contact, feedback, on-site service, tickets, checkout, downloads and API are individually rate-limited.
- Suspended users (`status != active`) cannot log in and are logged out by the `active` middleware on the next request.
- Session ID regenerated on login; session invalidated on logout.
- `SESSION_SECURE_COOKIE` must be `true` in production behind HTTPS.
- Password reset uses signed tokens with expiry and throttled endpoints.

### Authorization
- Role-based access control: `roles`, `permissions`, `role_user`, `permission_role`; `User::hasPermission()` is the single check, `super_admin` bypasses. Middleware `permission:slug` guards every admin route; `admin.access` is required for the whole `/admin` panel.
- Policies registered in `AppServiceProvider`: `OrderPolicy`, `TicketPolicy`, `LicensePolicy`, `ServiceRequestPolicy` enforce ownership. Controllers call `$this->authorize(...)` and also verify ownership on customer routes; admin pages check permissions inside controllers as a second layer.
- Hidden buttons are never the only control: every write route re-checks permission/ownership.
- Customer data isolation is covered by tests (orders, tickets, downloads, licenses).

### Payments
- Online payments are **disabled by default** (`PAYMENT_ONLINE_ENABLED=false`). Default gateway `manual` never charges automatically.
- An order is marked paid only by:
  1. `ZarinpalGateway::verify()` after a successful server-side verify call with the authority returned by the gateway, or
  2. an administrator using "ثبت پرداخت تأییدشده", which requires a non-empty payment reference.
- `OrderService::markPaid()` throws on an empty reference and on an already-paid order; it writes a `payments` row with `status=verified`, stores the reference and payload, and only then fulfils licenses/subscriptions/download access.
- Free orders (total = 0) are auto-paid and fulfilled immediately.
- Credentials (`ZARINPAL_MERCHANT_ID`, SMS keys, SMTP) live only in `.env`, never in the database, code or admin panel.

### Input, output, uploads
- All input validated with `$request->validate()`; outputs escaped with `{{ }}`.
- CMS rich text is sanitized by `HtmlSanitizer` (allowlist of tags/attributes, removes scripts, event handlers, `javascript:` URLs) before storage; rendered only with `{!! !!}` after sanitising.
- Uploads validated by MIME + extension + size (`config/nexora.php`): images JPG/PNG/WebP/GIF/SVG up to 4 MB, documents up to 10 MB, ticket/feedback attachments up to 8 MB (3 files). Stored with UUID file names under `storage/app/public`.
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
- Current CSP: `default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; font-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'`.
  `'unsafe-inline'`/`'unsafe-eval'` in `script-src` are required by Alpine.js and the inline theme bootstrap script.
- Admin panel sends `noindex,nofollow`.

### Audit and privacy
- Every admin write action calls `AuditLogger::log()` (action, description, subject, user id, IP, user agent). The log is visible at `/admin/audit` to users with `audit.view`.
- `.env`, private releases, SQLite files and logs are git-ignored; logs are not web-accessible.
- Customer license keys, API tokens and payment references are only visible to the owning customer and authorised staff.

## Operational recommendations

- Set `APP_DEBUG=false` in production (default in `.env.example`).
- Use HTTPS everywhere and `SESSION_SECURE_COOKIE=true`.
- Rotate the admin password and any API tokens after setup; delete staff accounts that leave.
- Restrict `admin.access` to trusted staff; `super_admin` has all permissions.
- Keep PHP, MySQL and Composer dependencies patched (`composer update` in a staging copy, then deploy).
- Review `/admin/audit` regularly and keep off-site backups.
- Before enabling Zarinpal, test in sandbox and verify the callback URL in the merchant panel.

## Known limitations / not verified

- No real Zarinpal merchant account or SMS provider was available; Zarinpal code follows the documented REST v4 flow but has not completed a live payment. Do not enable online payments without a sandbox/live test.
- Two-factor authentication fields exist in the schema but the 2FA flow is not implemented.
- CSP `script-src` allows inline scripts and `eval` because Alpine.js and the theme-init script need them. If you harden further, move the theme bootstrap to a hashed or external file and self-host video embed wrappers; test the site after any CSP change.
- `mysqldump`-based backup depends on `exec()` being allowed by the host; on locked-down shared hosting use the host's backup tool.
- MySQL runtime was not exercised locally (no MySQL in the build VM); the automated test suite runs on SQLite. Migrations use standard Laravel schema builder and avoid SQLite-only SQL.
