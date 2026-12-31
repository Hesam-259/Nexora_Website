# Nexora Audit Report — v0.2.1 (independent final audit)

Date: 2026-12-31
Branch: `freebuff/f27de5b78bd91b3b8e9ee51a`
Starting commit: `86662b0dcd155b0fa54379d8c7c06c9b801959d9` (`main`, v0.2.0)

## 1. Scope and method

The complete Laravel 12 codebase was re-inspected on top of the released v0.2.0 baseline: routes, middleware,
controllers (public, customer, admin, auth, API), policies, models, services, migrations, seeders, Blade views,
assets, console commands, tests, CI/release workflows and documentation. Each finding below was reproduced in code
or by a failing/regression test before the fix. All v0.2.1 fixes are additive to the v0.2.0 hardening; no existing
test was weakened or deleted (two tests were corrected only where they asserted the old buggy payment-row count/query
behaviour: `CommerceTest` placeholder count and `RefundAccountingTest` payment status lookup).

## 2. v0.2.1 findings and remediation

| ID | Severity | File / method | Root cause | Impact | Fix | Regression test |
| --- | --- | --- | --- | --- | --- | --- |
| V21-01 | P0 | `OrderService::markPaid`, `settleVerifiedPayment`, `cancel` | `markPaid` reused the first pending row regardless of placeholder state, overwriting a pending Zarinpal authority/attempt | Lost gateway attempt or false manual payment record | Reuse only unused placeholder rows (matching provider, null `provider_ref`/`ref_id`); otherwise create a new manual row; cancel only unused placeholders; preserve pending gateway attempts | `PaymentReconciliationTest` (manual payment vs pending online attempt, repeated manual confirmation, two attempts settle once) |
| V21-02 | P0 | `RefundService::completeRefund` | Full refund with only one selected item revoked only selected entitlements; line-sum vs amount check rejected discounted/shipping orders | Customer kept licenses/downloads after full refund; legitimate full refunds failed | Aggregate duplicate entries; for financially complete refunds auto-add all remaining units/allocations and reconcile item sums against the paid amount; mixed physical/digital handled | `RefundIntegrityTest` (selected item, all items/quantities, discount, shipping, mixed order, partial sequence) |
| V21-03 | P1 | `RefundService::completeRefund` | Duplicate item rows could exceed item quantity/value; duplicate refund reference and non-positive amounts not rejected consistently | Over-refund / duplicate submission and double entitlement manipulation | Validate aggregate quantity and value per item; reject duplicate reference per order and non-positive amounts; enforce remaining refundable value | `RefundIntegrityTest` (duplicate entries, line limit, duplicate reference, non-positive) |
| V21-04 | P1 | `Admin\OrderController::refund`, `ReturnController::update`, refund views | Admin had no item-level refund control; return update refunded blindly without selected item rows | Staff could not choose quantities/items; mismatch between refund and revoked entitlements | Added `admin.orders.refund` POST route, reusable refund-items partial, item/quantity/amount columns and direct refund form; return form filters selected rows; JS recalculates totals | `RefundIntegrityTest::test_admin_refund_and_return_forms_apply_item_level_selection` |
| V21-05 | P1 | `ExpireSubscriptionsCommand`, `OrderService` reconciliation | Release/expiry ran without first settling verified pending payments; unsettled verified payments had no timeout escalation | Paid stock/discounts could be released or settled inconsistently; stuck payments without review | `nexora:expire` reconciles verified payments first, then expires, then releases; escalation after `settlement_timeout_hours` (default 24); failed settlement blocks release | `PaymentReconciliationTest` (reconcile before expiration, timeout escalation, delayed callback) |
| V21-06 | P0 | TOTP/recovery verification in login challenge and security disable | Check-then-write on timestep/recovery codes allowed concurrent reuse | Replay of TOTP code or recovery code (`2FA` bypass) | Centralized `TwoFactorService::consumeTotp()` (conditional update + row lock) and `consumeRecoveryCode()` (locked re-read/remove) | `TwoFactorHardeningTest` (timestep once, recovery single-use, lowercase/nonexistent rejected) |
| V21-07 | P1 | `LoginController`, `TwoFactorChallengeController` | Pending 2FA challenge had no expiry; stale session state could persist | Replay/delayed challenge completion after credential compromise | Store `two_factor_pending_at`; expire after `TWO_FACTOR_CHALLENGE_SECONDS` (default 300) on GET/POST; clear pending state on success/failure/logout and normal login | `TwoFactorHardeningTest` (expired rejected/cleared, valid clears, normal login clears stale) |
| V21-08 | P1 | `routes/web.php`, 2FA/security controllers | Sensitive confirmation/disable endpoints lacked dedicated throttles | Brute-force code guessing against an authenticated staff session | Added per-route throttles for security confirmation/disable and related security actions; failed attempts audited | `TwoFactorHardeningTest::test_security_confirmation_endpoint_is_rate_limited` |
| V21-09 | P1 | `Admin\DashboardController` | Dashboard queried and displayed revenue/orders/users/audit data regardless of the viewer's permissions | Support staff could see financial/order/audit data outside their role | Permission-gated queries and empty collections; stats reflect zero without permission; audit/users/orders/tickets gated independently | `AuditRegressionTest::test_admin_dashboard_only_exposes_data_allowed_by_permissions` |
| V21-10 | P1 | `CartService::mergeOnLogin` | Merge did not validate stock per product/variant and silently merged unavailable items | Overselling or cart containing impossible quantities after login | Locked transaction merge, per-product/variant stock cap, skip unavailable/inactive items, merge notices flashed to cart | `CartDownloadIntegrityTest` (product stock cap, variant stock separately, inactive skip/notices) |
| V21-11 | P1 | `CartService::summary`, cart view, checkout | Cart summary ignored current stock for quantities above available (only zero stock), allowing checkout attempts with invalid quantity | Checkout errors/inconsistent totals; customer had no clear correction path | Summary now emits quantity issue per item, marks unavailable, recalculates safe totals; checkout rejects issues; cart page shows notices/max quantities | `CartDownloadIntegrityTest::test_cart_summary_reports_quantity_above_stock_and_blocks_checkout_until_corrected` |
| V21-12 | P1 | `CartService::add`, `OrderService` validation | Plan/variant IDs from another product or inactive records could be submitted; service/unpurchasable products not consistently rejected | Wrong plan price/entitlement manipulation | Validate product purchasability, plan/variant ownership and active state, variant product match; order creation revalidates `is_purchasable` | `CartDownloadIntegrityTest::test_cart_rejects_invalid_plan_variant_and_product_relationships` |
| V21-13 | P1 | `OrderService::createFromCart`, new migration | Idempotency key was tied only to the previous order and could be reused with different checkout data once cart was cleared | Key reuse could return/alter the wrong order or hide a new request | Persist `idempotency_request_fingerprint` (key + request/cart fingerprint); same key/fingerprint returns original order, different fingerprint is rejected even with empty cart | `CartDownloadIntegrityTest::test_idempotency_key_reuse_with_different_request_after_cart_cleared_is_rejected` |
| V21-14 | P1 | `InventoryService::commitOrder`, `releaseOrder` | Reservation transitions were not locked/idempotent against concurrent commands; variant product mismatch not guarded | Double stock movement or release of committed paid stock | Transactional locked transition checks per reservation/order; commit/release idempotent; variant ownership check; only pending reservations transition | `CartDownloadIntegrityTest::test_inventory_commit_and_release_are_idempotent`; existing `InventoryAndRefundTest` |
| V21-15 | P1 | `Admin\OrderController` shipments/status, `OrderService` state machine | Shipments could be added for unpaid orders; status route bypassed state machine on some paths; paid cancellation needed explicit refusal | Wrong fulfilment/shipping states and inventory consequences | Shipments require paid/processing/shipped-compatible order and valid transition; generic status changes use `transition()`; paid orders must be refunded, not cancelled | `CartDownloadIntegrityTest::test_shipment_requires_paid_order_and_uses_state_machine_for_status` |
| V21-16 | P0 | `DownloadController::canDownload` and download/list actions | Download authorization and dashboard listing used different rules; refunded/revoked/expired licenses coexisting with historical `download_access` could remain downloadable; deprecated versions/traversal/filename unsafe | Unauthorized access to paid files or inconsistent entitlements | Unified `canDownload()` for download and listing: free OR active valid license OR paid/partially-refunded digital order item without a license; any existing invalid/revoked/expired license denies; digital types only; deprecated versions and unsafe paths 404; filename sanitized | `CartDownloadIntegrityTest` (refund revokes and hides listing, physical/expired deny, deprecated/traversal reject, filename sanitized) |
| V21-17 | P1 | `LicenseService::expireDue`, `Api\LicenseApiController` | Expiry batch could abort on one bad row; API license endpoint could expose unpublished products | Partial expiry failure; draft product metadata leak | Chunked per-record expiry with `failed` count; API only for published products | Existing `LicenseApiTest`, `SubscriptionTest`/expiry tests; `nexora:expire` smoke |
| V21-18 | P1 | `Customer\LicenseController::deactivate`, Admin API token store | Staff with `licenses.view` passed policy view on customer route and could deactivate another user's activation; admin could submit wildcard `*` API ability not offered | Cross-customer mutation / over-privileged token creation | Explicit customer ownership abort for deactivation; API token abilities restricted to declared config list (wildcard rejected) | `AuditRegressionTest` (staff forbidden/owner succeeds; wildcard rejected, declared accepted) |
| V21-19 | P1 | `SecurityHeaders`, Blade layouts/partials, `resources/js/app.js` | CSP required `script-src 'unsafe-inline'`; inline `onsubmit`/`onclick` confirm handlers and inline scripts had no nonce | Weak XSS mitigation; any HTML injection could execute script | Per-response CSP nonce shared to views and `Vite::useCspNonce`; all inline scripts/JSON-LD tagged with nonce; inline handlers replaced with delegated `data-confirm`; script `'unsafe-inline'` removed (keeping `'unsafe-eval'` for Alpine and style `'unsafe-inline'`) | `AuditRegressionTest` (header nonce matches every script tag, no unsafe-inline in script-src, no inline event handlers on public/admin pages) |
| V21-20 | P2 | `config/app.php`, `config/session.php`, `.env.example` | Default timezone and secure-cookie behavior depended on environment; `.env.example` shipped `SESSION_SECURE_COOKIE=false` with https URL | Wrong local time display / insecure production cookie if template copied | `APP_TIMEZONE` default `Asia/Tehran`; session `secure` defaults true for https `APP_URL`; production `.env.example` uses `SESSION_SECURE_COOKIE=true`; new env settings documented | `AuditRegressionTest::test_default_timezone_is_asia_tehran`; doctor check |
| V21-21 | P2 | `Admin\ProductController::storeVariant` and migration/indexes | Duplicate assignment cosmetic bug; new queries lacked supporting indexes for order/payment/refund lookups | Minor code smell; slower refund/payment lookups at scale | Removed duplicate assignment; migration adds `orders.idempotency_request_fingerprint` and indexes on `payments(order_id,status)` / `refunds(order_id,reference)` with rollback | Migration fresh/rollback/reapply smoke on SQLite; `PaymentReconciliationTest` |

## 3. Previously verified v0.2.0 baseline (unchanged and retained)

The v0.2.0 hardening (payment state machine and `verified_pending_settlement`, canonical payment uniqueness,
refund accounting table, cart merge identity, checkout race/cart lock, password-change session/token revocation,
administrator TOTP enrollment/challenge, backup permissions/uniqueness, encrypted license keys and legacy
encryption command, RBAC/policies, private attachment/release authorization, API token abilities, SQLite/MySQL/MariaDB
migration hardening) was already released at `86662b0` and was re-verified by the full test suite below.

## 4. Verification performed locally (2026-12-31, PHP 8.2.28)

| Command / check | Result |
| --- | --- |
| `php vendor/bin/phpunit --colors=never` | **OK (160 tests, 1173 assertions)**, SQLite in-memory |
| `npm run build` | success (Vite production assets in `public/build/manifest.json`) |
| `composer validate --strict` | `./composer.json is valid` (local static PHP exits 139 on shutdown after output; see note) |
| `composer audit` | `No security vulnerability advisories found.` (same shutdown note) |
| `npm audit --audit-level=high` | `found 0 vulnerabilities` (exit 0) |
| `php artisan route:list --json` | 248 routes |
| `php artisan migrate:fresh --seed --force` on disposable SQLite file | exit 0 |
| `php artisan migrate:rollback --step=1 --force` then `migrate --force` | exit 0; new `2026_12_31_000001_add_idempotency_request_fingerprint_and_indexes` rolled back and re-applied |
| `php artisan nexora:doctor` on sample production env | exit 1 with expected configuration errors/warnings (empty `APP_KEY`, http URL, `SESSION_SECURE_COOKIE=false` in local sample .env, log mailer, no storage link, no shipping rate); no secrets printed |
| `php artisan nexora:expire` | exit 0: `Settled payments: 0, payments needing review: 0, expired subscriptions: 0, expired licenses: 0, cancelled expired orders: 0` |
| `php artisan nexora:backup` (SQLite) | exit 0; archive mode `640`; archive verified and extracted `database.sqlite` restored to fresh file; table counts after restore: `users=0`, `products=5`, `pages=8`, `settings=23`, `migrations=14` |
| `php artisan config:cache`, `route:cache`, `view:cache` | all exit 0; caches cleared again afterwards (`route:clear`, `view:clear`; local sample `.env` has no database file so `cache:clear` cannot connect — expected in this VM) |
| `vendor/bin/pint --test` | prints `PASS 214 files`; local static PHP process then exits 139/11 during shutdown (VM issue); GitHub Actions CI enforces a clean-exit Pint run |
| Backup archive contents test | `AuditRegressionTest::test_backup_archive_includes_private_storage_files` verifies database + private storage entries |
| CSP/header regression | `AuditRegressionTest::test_csp_uses_per_response_nonce_for_all_inline_and_vite_scripts` |

Local VM limitation: Composer and Pint write valid output and then the static PHP 8.2 binary in this workspace
terminates with signal 139/11 during shutdown; PHPUnit and Artisan commands exit normally. CI is the authoritative
full lint/MySQL/MariaDB/Browser gate.

## 5. Security results

- Fixed: payment placeholder overwrite, refund entitlement reconciliation and aggregate validation, atomic 2FA
  consumption, challenge expiry/throttles, dashboard data isolation, guest merge stock, cart quantity/plan/variant
  validation, checkout request fingerprint, inventory transition idempotency, shipment/state-machine guards,
  unified download authorization (refund/expired/deprecated/traversal/filename), license activation ownership,
  API wildcard rejection, nonce-based CSP without script `'unsafe-inline'`, secure cookie/timezone defaults.
- Verified retained controls: RBAC + policies, customer isolation tests, internal ticket notes hidden at query
  level, private attachment/release authorization, API token abilities/expiry/revocation, encrypted license keys
  with hash lookup, CSRF, rate limiting, explicit trusted proxies, security headers, `noindex` admin, signed
  expiring password reset tokens, backup permissions/uniqueness.
- Remaining limitations: CSP still requires `'unsafe-eval'` for the standard Alpine.js build and style
  `'unsafe-inline'` for dynamic style attributes; email verification remains optional/disabled; live Zarinpal,
  SMS/SMTP and live `mysqldump` host verification are not available in this environment.

## 6. CI and release state

- GitHub Actions workflows (SQLite, MySQL 8, MariaDB 10.11, frontend build/audit, Playwright browser QA,
  release packaging) run on the PR/merge commit for this branch; results are recorded in the final release report
  and GitHub Actions run history.
- `VERSION` is `v0.2.1`; the release workflow publishes `nexora-source-v0.2.1.zip`,
  `nexora-production-v0.2.1.zip`, `SHA256SUMS.txt` and release notes without overwriting v0.2.0.

## 7. Release verdict

All local gates available in this VM passed on the v0.2.1 working tree (PHPUnit 160 tests / 1173 assertions, Vite
build, Composer/npm audits, SQLite migrate/rollback/re-migrate/seed, backup/restore, doctor, cache checks, routes).
No known P0/P1 code, financial, security or migration defect remains from the listed and independently found issues.
Remaining limitations are external credentials/services and documented CSP/Alpine constraints.

**Verdict: READY WITH DOCUMENTED LIMITATIONS**
