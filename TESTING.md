# Testing — Nexora

## Running the automated tests

```bash
export PATH="$HOME/.local/php:$PATH"   # development VM only
php artisan test
```

- Runner: PHPUnit via `php artisan test` (or `vendor/bin/phpunit`).
- Environment: `phpunit.xml` sets `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, array cache/session/mail. Feature tests use `RefreshDatabase` and `$this->seed()`.
- No external services are needed: payments and SMS are disabled by default, mail uses `array`, files use `Storage::fake` where needed, Zarinpal HTTP calls use `Http::fake`.

Last recorded local run (v0.2.0, 2026-12-29): **116 passed, 797 assertions** on SQLite in-memory with PHP 8.2.28. `vendor/bin/pint --test` (207 files), `composer validate --strict`, `composer audit` (no advisories), `npm audit` (0 vulnerabilities) and `npm run build` also pass.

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
| `vendor/bin/phpunit` | 116 passed, 797 assertions (SQLite in-memory), PHP 8.2.28 |
| `vendor/bin/pint --test` | PASS, 207 files |
| `composer validate --strict` | valid |
| `composer audit` and `composer audit --no-dev` | no security advisories |
| `npm run build` | success (Vite 7, `public/build/manifest.json`) |
| `npm audit` | 0 vulnerabilities |
| `php artisan migrate:fresh --seed --force` (SQLite file) | success |
| `php artisan route:list` | 247 routes |
| `php artisan nexora:doctor` (production env sample) | exit 0, expected warnings only |
| `php artisan nexora:backup` (SQLite) | success, archive mode `0640`, SHA-256 printed, verified contents |
| Disposable restore test | extracted archive to a clean directory, verified table counts, booted application and served 18 public URLs with HTTP 200 |
| Legacy migration upgrade tests | duplicate carts and duplicate verified payments migrated, rolled back and reapplied successfully |

## Not verified (honest limitations)

- **MySQL 8 / MariaDB:** no server binaries in this VM. CI (`ci.yml`) runs a full migration/rollback/test cycle on MySQL 8 (PHP 8.3) and MariaDB 10.11 (PHP 8.3); check the workflow result on the final commit/PR before production.
- **Browser QA:** the cloud browser was unavailable and the local Chromium build lacked system libraries in this VM. `tests/Browser/qa.mjs` and `.github/workflows/browser-qa.yml` cover public/customer/admin pages, 390/768/1024/1280/1440 px viewports, three themes, console/network errors and horizontal overflow when CI runs.
- **Live payment/SMS/SMTP:** no merchant/provider credentials; integrations remain disabled by default. Zarinpal flows are covered with `Http::fake`.
- **MySQL backup:** `mysqldump` path depends on host binary and `proc_open`; only SQLite backup/restore was exercised locally.
- **Manual visual review:** screenshots from CI are saved as workflow artifacts and should be reviewed by an operator before launch.

## Adding tests

- Extend `Tests\TestCase` helpers: `$this->makeUser('role')` and `$this->makeProduct([...])`.
- Use `$this->seed()` in `setUp()` for tests that render public pages or need roles/settings.
- Prefer assertions on database state and HTTP status; avoid asserting on editable placeholder content text.
