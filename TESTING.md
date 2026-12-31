# Testing — Nexora

## Running the automated tests

```bash
export PATH="$HOME/.local/php:$PATH"   # development VM only
php artisan test
```

- Runner: PHPUnit via `php artisan test` (or `vendor/bin/phpunit`).
- Environment: `phpunit.xml` sets `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, array cache/session/mail. Feature tests use `RefreshDatabase` and `$this->seed()`.
- No external services are needed: payments and SMS are disabled by default, mail uses `array`, files use `Storage::fake` where needed, Zarinpal HTTP calls use `Http::fake`.

Last recorded local run (v0.2.2, 2026-12-31): **176 passed, 1415 assertions** on SQLite in-memory with PHP 8.2.28. `composer validate --strict` is valid, `composer audit` reports no advisories, `npm audit` reports 0 vulnerabilities and `npm run build` succeeds. Local Composer/Pint commands print valid output and then the static PHP 8.2 binary exits with signal 139/11 during shutdown (VM issue). Pint fixes were applied and `vendor/bin/pint --test` prints `PASS 214 files` before that shutdown exit; GitHub Actions CI remains the clean-exit gate.

## What is covered

| File | Coverage |
| --- | --- |
| `PublicSiteTest.php` | Core public pages 200, product/blog detail, 404, API health, RTL/Persian markers |
| `AuthTest.php` | Registration, login, suspended user, guest redirects, logout |
| `AdminAccessTest.php` | Customer forbidden from `/admin`, RBAC enforcement, admin pages, CMS page/section/revision, settings, product update, roles |
| `CommerceTest.php` | Server-side cart price, unpurchasable rejection, checkout order/invoice/pending payment/no license, `markPaid` validation, canonical single payment, admin mark-paid, free order, cross-account order isolation, discounts |
| `PaymentStateMachineTest.php` | Normal gateway payment, rejection, unknown authority, amount mismatch, duplicate callback, settlement failure + retry, cancelled order callback, timeout, malformed response, second payment on paid order, unique provider reference |
| `RefundAccountingTest.php` | Full/partial refunds, multi-product item-level revocation, multiple licenses per quantity, multiple partial refunds, over-refund, foreign/duplicate return request, validation failure, mid-transaction rollback |
| `DiscountExpirationTest.php` | Digital-only, physical tracked/untracked, mixed orders, paid order never released, cancelled + repeated idempotent expiration |
| `CartCheckoutHardeningTest.php` | Merge by product/plan/variant, quantity cap, price changes (product/plan/variant), inactive/deleted products, expired discounts, stock-limited quantity updates, zero/unlimited/free stock |
| `CheckoutIdempotencyTest.php` | Repeated key returns same order, key reuse with different cart rejected, DB unique constraint, failed checkout preserves cart |
| `MigrationUpgradeTest.php` | Legacy SQLite DB with duplicate carts merged before unique indexes; null owners allowed; hardening rollback; duplicate verified payment reconciliation; payment migration rollback/reapply |
| `TwoFactorAuthTest.php` | TOTP RFC vector, admin enrollment, confirmation, login challenge, replay rejection, one-time recovery codes, disable flow |
| `SecurityHardeningTest.php` | Password change session/token revocation, legacy license validation and encryption command (`--dry-run` and real run) |
| `LicenseApiTest.php` | Bearer token required, validate, product mismatch, revoked/expired licenses, activation idempotence/limit/deactivate, latest version |
| `DownloadSecurityTest.php` | Guest redirect, no-license 403, authorised download headers/counter, cross-customer 403, expired subscription 403, free product access |
| `SupportFlowTest.php` | Contact message, honeypot, guest feedback/tracking, on-site service, tickets, isolation, replies, internal notes, profile/address |
| `TicketPrivacyTest.php` | Internal notes hidden from customers, visible to staff, internal flag rejected for customers, attachment authorization and denial |
| `DataProtectionTest.php` | Product soft delete/restore, user anonymization, draft/scheduled hiding, SVG rejection, release extension/checksum, audit key masking, tracking privacy |
| `InventoryAndRefundTest.php` | Variant reservations/commit, overselling, state machine, movements, license quantity, discount reservation lifecycle, refund record, subscription/license sync/expiry, shipping/bundles |
| `BackupCommandTest.php` | Backup failure when DB missing, valid archive contains non-empty database entry |
| `DoctorCommandTest.php` | Dangerous production settings reported without exposing secrets |

## Verification performed locally (2026-12-29)

| Command / check | Result |
| --- | --- |
| `vendor/bin/phpunit` | 160 passed, 1173 assertions (SQLite in-memory), PHP 8.2.28 |
| `vendor/bin/pint --test` | prints `PASS 214 files`; local static PHP exits 139/11 at shutdown after output (GitHub Actions CI is the clean-exit gate) |
| `composer validate --strict` | valid (local static PHP exits 139 after output) |
| `composer audit` | no security advisories (local static PHP exits 139 after output) |
| `npm run build` | success (Vite 7, `public/build/manifest.json`) |
| `npm audit --audit-level=high` | 0 vulnerabilities |
| `php artisan migrate:fresh --seed --force` (disposable SQLite file) | success |
| `php artisan migrate:rollback --step=1 --force` then `migrate --force` | success (new 2026_12_31 fingerprint/index migration) |
| `php artisan route:list --json` | 248 routes |
| `php artisan nexora:doctor` (production-like env) | exits 0 with only warnings (session encryption, log mailer, missing storage link, no flat shipping rate, disabled 2FA enforcement); exits non-zero on blocking errors (empty key, debug on, http URL, insecure cookie, wildcard proxies, missing payment merchant id) |
| `php artisan nexora:expire` | exit 0 (0 settled/review/expired/cancelled) |
| `php artisan nexora:backup` (SQLite) | success, archive mode `640`, verified contents; restored `database.sqlite` table counts users=0, products=5, pages=8, settings=23, migrations=14 |
| `config:cache`, `route:cache`, `view:cache` | success; caches cleared (local sample `.env` has no SQLite file so cache store clear is skipped/expected) |
| Legacy migration upgrade tests | duplicate carts and duplicate verified payments migrated, rolled back and reapplied successfully |

## CI verification (v0.2.0 baseline commit `551aa70`, PR #1; v0.2.1 workflows run on the v0.2.1 PR/merge commit)

All five GitHub Actions checks passed:

| Workflow job | Result |
| --- | --- |
| PHP tests, lint and security (sqlite) | PASS |
| PHP tests, lint and security (mysql) — MySQL 8.0, PHP 8.3, migrate/rollback/re-migrate/routes/tests | PASS |
| MariaDB 10.11 migration and tests (PHP 8.3) — migrate/rollback/re-migrate/tests | PASS |
| Frontend build and audit — npm ci, npm run build, npm audit | PASS |
| Playwright smoke and screenshots — 92 screenshots, 5 viewports, 3 themes, public/customer/admin pages | PASS, 0 errors |

Screenshots are uploaded as the `browser-qa-artifacts` workflow artifact and were manually inspected for home, all
three themes, products, cart, login, customer dashboard, admin dashboard, admin orders (mobile) and admin security.
The CI matrix caught and we fixed two MySQL strict-mode issues before this pass: `payments.status` needed widening for
`verified_pending_settlement` and `users.two_factor_secret` needed `text` for encrypted TOTP secrets.

## Not verified (honest limitations)

- **Live payment/SMS/SMTP:** no merchant/provider credentials; integrations remain disabled by default. Zarinpal flows are covered with `Http::fake`.
- **MySQL backup:** `mysqldump` path depends on host binary and `proc_open`; only SQLite backup/restore was exercised locally.
- **CSP:** `'unsafe-eval'` remains required by the standard Alpine.js build and style `'unsafe-inline'` for dynamic style attributes; script `'unsafe-inline'` is removed and scripts use a per-response nonce.
- **Local browser:** this VM has no browser runtime for visual inspection of the nonce CSP and item-level refund UI; those changes are covered by HTTP/HTML/feature tests and the CI Playwright workflow.
- **Production legacy data:** run `php artisan nexora:encrypt-licenses --dry-run` then `php artisan nexora:encrypt-licenses` after taking a backup if the production database predates license encryption.

## Adding tests

- Extend `Tests\TestCase` helpers: `$this->makeUser('role')` and `$this->makeProduct([...])`.
- Use `$this->seed()` in `setUp()` for tests that render public pages or need roles/settings.
- Prefer assertions on database state and HTTP status; avoid asserting on editable placeholder content text.
