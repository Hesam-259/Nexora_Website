# Nexora Audit Report — v0.2.0 (final)

Date: 2026-12-29
Branch: `freebuff/f27de5b78bd91b3b8e9ee51a`
Starting commit: `2aba423b1bb55322ece30413f83338cc3c7509a1` (`main`, v0.2.0-rc.2)

## 1. Scope and method

The complete Laravel 12 codebase was inspected against `main` at the starting commit: routes, middleware,
controllers (public, customer, admin, API), policies, models, services, migrations, seeders, Blade views,
assets, console commands, tests, CI/release workflows and documentation. All listed findings were verified
in the actual code before fixing. Additional defects were found independently and are included below.

## 2. Findings and remediation

| ID | Severity | File / method | Root cause | Impact | Fix | Regression test |
| --- | --- | --- | --- | --- | --- | --- |
| P-A1 | P0 | `PaymentController::callback`, `ZarinpalGateway::verify`, `OrderService::markPaid` | Callback showed success even if `markPaid` threw; gateway marked payment `verified` before settlement | Verified payment with unpaid order, untraceable failure | Added `verified_pending_settlement` state; success only after settlement commits; settlement error stored; reconciliation retries via callback and `nexora:expire` | `PaymentStateMachineTest` (settlement failure, retry, timeout, malformed response, duplicate, cancelled) |
| P-A2 | P0 | `OrderService::settleVerifiedPayment` | Late gateway callback on cancelled order could mark it paid | Inconsistent financial state / free entitlement | Cancelled/unpayable/refunded orders flagged for review, never paid; evidence retained | `PaymentStateMachineTest::test_callback_after_order_cancellation_does_not_mark_it_paid` |
| P-B1 | P0 | `RefundService::completeRefund` | Any refund revoked all digital entitlements of the order | Customers lost licenses/subscriptions for unrelated products | Added `refund_items`; revoke only refunded units; full refund revokes remaining units | `RefundAccountingTest` (multi-product, quantity, partial/full) |
| P-B2 | P1 | `RefundService::completeRefund` | Rejected `partially_refunded` orders; validated paid amount outside transaction; did not validate return request owner; duplicate refunds possible | Multiple partial refunds impossible; over-refund/foreign return risk | Accept `partially_refunded`; lock order and validate inside transaction; paid amount from verified payments; return ownership and duplicate-return checks | `RefundAccountingTest` |
| P-C1 | P1 | `OrderService::releaseExpiredReservations` | Expiration discovered orders only via active inventory reservations | Digital-only/untracked abandoned orders kept discount capacity forever | Expire discount reservations independently with chunked queries; paid orders consume/never release; cancelled idempotent | `DiscountExpirationTest` |
| P-C2 | P1 | `OrderService::releaseExpiredReservations` | Paid order with active expired reservation would be released (or null-order crash) | Paid stock could be resold | Paid orders commit reservation; cancelled release; orphan order ids released without crash | `DiscountExpirationTest::test_paid_order_reservation_is_never_released` |
| P-D1 | P0 | `ZarinpalGateway::verify`, `OrderService::markPaid` | Gateway updated its payment to verified and `markPaid` created a second verified payment | Duplicate financial records / double counting | One canonical row promoted in place; `ref_id` separate from authority; unique `(provider, provider_ref)` with legacy duplicate reconciliation | `PaymentStateMachineTest::test_normal_payment_...`, `test_provider_reference_is_unique_in_database`; `MigrationUpgradeTest::test_payment_migration_...` |
| P-E1 | P0 | `2026_12_18_000001_add_hardening_columns_and_tables.php` | Unique cart indexes added without reconciling legacy duplicate carts | Upgrade failure or cart data loss | Migration merges duplicate carts/items (cap 100) before unique indexes; null owners preserved; rollback verified | `MigrationUpgradeTest` |
| X-A1 | P1 | `CartService::mergeOnLogin` | Ungrouped `orWhere('variant_id')` bypassed product/plan filters | Wrong items merged/updated | Exact nullable product/plan/variant match in transaction with locks | `CartCheckoutHardeningTest` |
| X-B1 | P1 | `OrderService::createFromCart`, `CheckoutController::store` | Lock on nonexistent idempotency row does not serialize inserts; unique violation became 500; key could be reused for different cart | Duplicate orders or unexplained 500; key reuse mismatch | Catch unique race and return winning order; cart lock; fingerprint binding persisted in `idempotency_fingerprint` | `CheckoutIdempotencyTest` |
| X-D1 | P1 | `CartService::summary` | Displayed totals used stored `cart_items.unit_price` while checkout used DB prices | Customer saw stale totals; discount/shipping inconsistent | Summary recalculates from DB, persists corrected price, reports `price_changes` and `issues`; view displays notices | `CartCheckoutHardeningTest` |
| X-D2 | P1 | `CartService::updateQuantity`, cart view | Quantity update skipped stock checks; cart view crashed when a product was deleted (`$item->product->...`) | Oversell from cart; 500 on deleted product | Stock/product validation on update; view handles missing/unavailable product | `CartCheckoutHardeningTest::test_inactive_or_deleted_product...`, `test_quantity_update_...` |
| X-E1 | P1 | `AccountController::updatePassword`, `NewPasswordController::reset` | Password change did not invalidate other sessions or API tokens | Stolen sessions/tokens remained valid | Rotate remember token, delete other/all sessions, revoke active API tokens | `SecurityHardeningTest::test_password_change_...` |
| X-E2 | P2 | `BackupCommand` | Backup filename collisions within same minute; world-readable archive permissions | Overwritten backup / customer data exposure | Unique suffix; `chmod 0640`; verified archive retained | Existing backup tests + manual restore verification |
| X-E3 | P2 | `LicenseService::validate`, `License` fallback | Validation loaded every null-hash license into memory for legacy keys | Slow validation / DoS on large legacy table | Indexed query on `license_key`; new `nexora:encrypt-licenses` command (`--dry-run`) | `SecurityHardeningTest` |
| X-E4 | P1 | Dependencies | Advisories published for `egulias/email-validator`, `league/commonmark`, `nesbot/carbon`, `nette/utils` | Known security advisories | Updated within PHP 8.2 constraints; `composer audit` reports none | `composer audit`; full test suite |
| X-E5 | P1 | Administrator authentication | 2FA fields existed without a working flow | Administrators could not enable second factor | Implemented TOTP enrollment, confirmation, hashed one-time recovery codes, replay protection, login challenge and disable flow with encrypted secret storage | `TwoFactorAuthTest` |
| X-E6 | P1 | Payment references | Duplicate provider references could be recorded across orders | Duplicate/ambiguous reconciliation, double-credit risk | Unique index plus friendly service validation | `PaymentStateMachineTest` |
| X-E7 | P2 | `PaymentController`/admin view | Settlement errors were only in logs | Staff could not see required manual review | `payments.settlement_error` surfaced in admin order payment history | `PaymentStateMachineTest`; view inspection |
| X-DB1 | P1 | `payments.status`, `users.two_factor_secret` column lengths | Original 20-char status could not hold `verified_pending_settlement` and encrypted TOTP secrets exceeded 255 chars; SQLite does not enforce lengths, so CI MySQL/MariaDB caught it | Payment settlement errors and 2FA enrollment failed in MySQL strict mode | Widened `payments.status` to 40 chars and `users.two_factor_secret` to text in the new migrations, with rollback normalization | `PaymentStateMachineTest`, `TwoFactorAuthTest`, `MigrationUpgradeTest`; verified by MySQL 8/MariaDB 10.11 CI |

## 3. Migrations added/changed

- `2026_12_18_000001_add_hardening_columns_and_tables.php` — added duplicate-cart reconciliation before unique indexes (upgrade-safe, rollback verified on SQLite; CI covers MySQL 8 / MariaDB 10.11).
- `2026_12_29_000001_payment_settlement_and_refunds.php` — `payments.ref_id`, `payments.settlement_error`, unique `(provider, provider_ref)` after duplicate reconciliation, `orders.idempotency_fingerprint`, `refund_items`; reversible.
- `2026_12_29_000002_add_two_factor_hardening_columns.php` — `users.two_factor_confirmed_at`, `two_factor_recovery_codes`, `two_factor_last_timestep`; reversible.

## 4. Verification results recorded in this VM

Environment: PHP 8.2.28 CLI (static build), SQLite 3, Node 24/npm 11 in the build VM; MySQL 8.0, MariaDB 10.11 and Playwright Chromium were exercised in GitHub Actions CI (see rows below).

| Check | Result |
| --- | --- |
| `vendor/bin/phpunit` (SQLite in-memory) | **116 tests, 797 assertions — OK** |
| `vendor/bin/pint --test` | PASS — 207 files |
| `composer validate --strict` | valid (`./composer.json is valid`) |
| `composer audit` / `--no-dev` | **No security vulnerability advisories found** after dependency updates |
| `npm run build` | success (Vite 7, `public/build/manifest.json`) |
| `npm audit` | 0 vulnerabilities |
| `php artisan migrate:fresh --seed --force` (SQLite file) | success |
| `php artisan route:list` | 247 routes load |
| `php artisan nexora:doctor` (production env sample, SQLite) | exit 0, only expected warnings (log mailer, no storage link, no shipping rate, session encrypt false) |
| `php artisan nexora:backup` (SQLite) | success, archive 0640, SHA-256 printed, verified contents |
| Restore test (disposable SQLite) | extracted `database.sqlite`, verified table counts (users=1, products=5, pages=8, settings=23), application booted and served pages |
| HTTP smoke (public pages on `php -S` with restored/seeded DB) | 18/18 public/status URLs returned 200 |
| Migration upgrade tests | legacy SQLite database with duplicate carts/payments migrated, rollback and reapply pass |
| MySQL 8 (CI, PHP 8.3) | **PASS** on code commit `551aa70` via GitHub Actions (`PHP tests, lint and security (mysql)`): fresh migrate/seed, rollback, re-migrate, 247 routes and full 116-test suite. |
| MariaDB 10.11 (CI, PHP 8.3) | **PASS** on code commit `551aa70` via GitHub Actions (`MariaDB 10.11 migration and tests`): fresh migrate/seed, rollback, re-migrate and full 116-test suite. |
| Browser QA (CI, Playwright) | **PASS** on code commit `551aa70`: 92 screenshots across 390/768/1024/1280/1440 viewports and dark/light/nexora themes, public/customer/admin pages, 0 console/network errors, 0 horizontal overflow. Screenshots manually inspected (home, themes, products, cart, login, dashboard, admin dashboard/orders/security). |
| Live Zarinpal/SMS/SMTP | **Not run** (no credentials/providers; integrations remain disabled by default). |

## 5. Security results

- Fixed: payment integrity/state machine, canonical payment uniqueness, refund entitlement isolation, cart merge identity, checkout idempotency race, password-change session/token revocation, admin 2FA with replay protection, backup permissions/uniqueness, dependency advisories, legacy license fallback performance/encryption tooling.
- Verified controls retained: RBAC + policies, customer resource isolation tests, internal ticket notes hidden at query level, private attachment/release authorization, API token abilities/expiry/revocation, encrypted license keys with hash lookup, CSRF, rate limiting, explicit trusted proxies, security headers, `noindex` admin, signed/expiring password reset tokens.
- Remaining limitations: CSP still requires `'unsafe-inline'`/`'unsafe-eval'` for Alpine.js and inline theme bootstrap (documented); email verification remains optional/disabled; live payment/SMS/SMTP not exercised.

## 6. Release verdict

All mandatory local and CI gates passed on the final code commit `551aa70`: PHPUnit (SQLite), MySQL 8, MariaDB 10.11,
Pint, Composer/NPM audits, Vite build, route/config checks, legacy migration upgrade/rollback, SQLite backup and
disposable restore, production ZIP clean-install smoke, and Playwright browser QA across five viewports and three
themes. Remaining limitations are external or explicitly accepted and are documented in `TODO.md` and `TESTING.md`
(live Zarinpal/SMS/SMTP credentials, MySQL `mysqldump` path not exercised on a live host, CSP inline/eval for Alpine.js).

**Verdict: READY WITH DOCUMENTED LIMITATIONS** (no known P0/P1 code, security, financial or migration defects remain).
