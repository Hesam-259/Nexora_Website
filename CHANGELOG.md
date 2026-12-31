# Changelog

## v0.2.2 — 2026-12-31 (production-readiness audit and hardening)

### Payments, refunds and fulfillment
- Separated payment state from fulfillment state: partial refunds now set only `payment_status=partially_refunded` and keep the order fulfillment status unchanged, so remaining physical items can still be shipped and customers can still request valid returns. A full refund sets `payment_status=refunded` and terminal `status=refunded`.
- Gateway initiation is idempotent: an order with an active unpaid attempt within `PAYMENT_GATEWAY_ATTEMPT_MINUTES` reuses it; expired attempts are cancelled; initiation uses an order row lock. Callback verification locks the payment and checks authority, order, amount and currency.
- Duplicate successful gateway payments on an already-paid order now become terminal `duplicate_charge` (settlement error `duplicate_payment_for_paid_order`) instead of retrying `verified_pending_settlement` forever. Cancelled/not-payable/amount-mismatch verified payments become `manual_review`.
- Administrators can resolve a duplicate charge from the order page (`admin.orders.duplicate.resolve`) by recording a confirmed refund (linked through `refunds.payment_id`) or dismissing it with an audit note; duplicate charges stay visible in reconciliation and are never silently discarded or marked refunded without evidence.
- Refund references are unique per `(provider, reference)` across all orders via a new `refunds.provider` namespace (default `manual`); existing duplicate references are renamed in the migration.

### Returns, inventory and accounting
- Return requests use an explicit state machine: `requested → approved|rejected`, `approved → received|rejected`, `received → refund_awaiting|refunded`, `refund_awaiting → refunded`; rejected/refunded are terminal. Direct `requested → refunded` is rejected.
- Physical items are restocked only on `received` with an explicit `restock` confirmation, after an authorized check, using idempotent inventory movement reference `RETURN-{id}-ITEM-{itemId}` and `return_requests.restocked_at`; partial returns are supported.
- Refund completion remains item-level with aggregated quantities, remaining refundable balance checks, full-refund reconciliation and entitlement revocation.

### Subscriptions, licenses and downloads
- Pending subscriptions suspend licenses; cancelled subscriptions revoke licenses; expired subscriptions and active subscriptions past `ends_at` expire licenses; reactivation of an expired subscription requires extending `ends_at`; renewal extends from the existing future end date and is idempotent via a hidden `renewal_key` stored in `subscriptions.last_renewal_key`.
- Download eligibility checks digital product types (`software, digital, hybrid, bundle`) before free/paid logic, so free physical products never receive software downloads. The download center and download endpoint share the same entitlement rule and reject future-dated, fileless, missing-file and unsafe-path releases.
- Latest-version API supports an explicit `channel` (`stable` or `beta`), excludes future-dated/deprecated/fileless/missing-file versions, scopes `is_latest` per channel in admin, and no longer returns the plaintext license key in validation responses.

### Security and operations
- Disabling admin 2FA now consumes the matched TOTP timestep atomically (replay of enrollment/login/disable codes is rejected) and keeps recovery-code consumption atomic.
- Added optional enforcement policy `NEXORA_REQUIRE_ADMIN_2FA` (`RequireAdminTwoFactor` middleware, disabled by default to avoid lockout); `nexora:doctor` warns when it is off.
- Ticket assignment is restricted to active staff accounts through `User::eligibleStaff()`; admin return restocking requires an explicit confirmation.
- Uploads: media library and release uploads validate detected MIME against an explicit extension-to-MIME map, reject active/executable content and SVG, derive server-side extensions from detected MIME, and clean up orphaned files on database failure. Product image uploads derive extensions from MIME and remove replaced files.
- `HtmlSanitizer` URL handling now strips control characters/whitespace, decodes entities and rejects obfuscated dangerous schemes; links get safe `rel`.
- `.env.example` is now a local HTTP-safe template (`APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://127.0.0.1:8000`, `SESSION_SECURE_COOKIE=false`); production security defaults moved to the new `.env.production.example`.
- CI `nexora:doctor` step is blocking (no `|| true`) and runs with a production-like environment.
- Admin dashboard now reports gross paid, completed refunds, net revenue, partial/full refunds, pending/failed and duplicate-charge counts with documented definitions.

### Database and tests
- New migration `2026_12_31_000002_final_integrity_hardening.php`: adds `refunds.provider`/`payment_id`, renames duplicate refund references and adds unique `(provider, reference)`, adds `subscriptions.last_renewal_key`, `return_requests.restocked_at`, normalizes legacy order status `partially_refunded` to `processing` with payment status preserved, and adds indexes. Reverse migration is provided.
- Test suite expanded to **176 tests / 1415 assertions**, including new `tests/Feature/FinalHardeningTest.php` (16 regression tests). Existing tests were updated only where they asserted the old buggy behavior (partial refund status, duplicate charge status, cancellation review state, 2FA code reuse, direct return refund transition, license latest-version file presence).
- Release workflow defaults to `v0.2.2`; documentation updated for local/production env templates, upgrade steps, payment/return/download/license state rules and verification results.


## v0.2.1 — 2026-12-31 (independent audit and hardening)

### Payments and refunds
- `OrderService::markPaid()` preserves pending gateway attempts: it reuses only an unused placeholder row with matching provider and null `provider_ref`/`ref_id`, creates a new manual payment row otherwise, and cancels only unused placeholders. Settlement and cancellation use the same placeholder policy.
- Verified gateway payments that fail internal settlement stay recoverable, are retried by `nexora:expire` (reconciliation runs before reservation release), and escalate after `PAYMENT_SETTLEMENT_TIMEOUT_HOURS` (default 24).
- `RefundService` aggregates duplicate item rows, validates aggregate quantity/value, rejects duplicate refund references per order and non-positive amounts, enforces remaining refundable value, and auto-reconciles all remaining item units on full refunds (including discounts/shipping and mixed orders).
- Admin order page and `/admin/returns` now support item-level refund selection and quantity/amount review; `data-confirm` replaced inline confirmation handlers.
- New migration `2026_12_31_000001_add_idempotency_request_fingerprint_and_indexes.php` adds `orders.idempotency_request_fingerprint` and indexes `payments(order_id,status)` and `refunds(order_id,reference)`.

### Security and accounts
- TOTP and recovery-code consumption are atomic and single-use via `TwoFactorService` (conditional timestamp update with row lock; locked recovery-code re-read/removal).
- Pending two-factor login challenges expire after `TWO_FACTOR_CHALLENGE_SECONDS` (default 300) and stale pending state is cleared on login/logout/failure.
- Security confirmation/disable routes are rate-limited; admin dashboard computes and shows data only for permissions held; customer license deactivation requires ownership; admin API token creation rejects wildcard `*` ability.
- CSP now uses a per-response nonce for all inline and Vite scripts (`script-src 'self' 'nonce-…' 'unsafe-eval'`); `'unsafe-inline'` scripts and inline event handlers were removed. `'unsafe-eval'` remains for Alpine.js standard build and style `'unsafe-inline'` remains for dynamic style attributes.
- Default `APP_TIMEZONE` is `Asia/Tehran`; session cookie `secure` defaults to true for https `APP_URL`, and `.env.example` sets `SESSION_SECURE_COOKIE=true` for its https production template.

### Commerce, downloads and orders
- Guest cart merge validates stock per product/variant, caps quantities and reports adjustments; cart summary reports quantity-above-stock issues and blocks checkout until corrected.
- Cart rejects plans/variants belonging to other products, inactive plans/variants and unpurchasable products; checkout idempotency binds a fingerprint of the request/cart to the key so a reused key with different data is rejected even after the cart is cleared.
- Inventory commit/release are transactional, locked and idempotent; order status changes and shipments use the state machine and shipments require a paid order.
- Download entitlement is unified in `DownloadController::canDownload()`: free, active valid license, or paid/partially-refunded digital item without a license; any invalid/revoked/expired license denies; digital product types only; deprecated versions and unsafe paths return 404; filenames are sanitized; license expiry processes records individually with failure counts.

### Tests and documentation
- Test suite expanded to **160 tests / 1173 assertions** with new `PaymentReconciliationTest`, `RefundIntegrityTest`, `TwoFactorHardeningTest`, `CartDownloadIntegrityTest` and `AuditRegressionTest`.
- Release workflow defaults to `v0.2.1`; documentation updated for nonce CSP, new env settings, migration and verification results.

## v0.2.0 — 2026-12-29 (final hardening release)

### Payments, orders and checkout
- **Payment state machine:** gateway verification (`verified_pending_settlement`) is now separate from internal order settlement (`verified`). Success is shown only after the settlement transaction commits. Failed settlement keeps gateway evidence and is retried by callback or `nexora:expire` reconciliation.
- **Canonical payments:** one payment row per attempt is promoted in place; no duplicate verified payment records. `provider_ref` (authority) and `ref_id` (gateway reference) are stored separately, with a unique `(provider, provider_ref)` index and safe reconciliation of historical duplicates (`status=duplicate`).
- **Cancelled orders:** a late verified gateway callback never marks a cancelled order paid; the payment is kept as `verified_pending_settlement` with `settlement_error=order_cancelled_before_callback` for manual review/refund.
- **Checkout idempotency:** unique-key races now return the winning order instead of a 500; a request fingerprint binds the key to the intended checkout data and a new `idempotency_fingerprint` column detects reuse for unrelated carts.
- **Cart pricing:** totals always use current DB prices, stale prices are detected and reported (`price_changes`), and unavailable/deleted/inactive products are shown safely and block checkout.
- **Cart merging:** fixed ungrouped `OR` variant condition; product/plan/variant identity now matches exactly, quantity merges remain capped at 100.
- **Cart stock checks:** quantity updates validate stock and product availability.

### Refunds
- Item-level refund accounting (`refund_items`) with quantities and amount validation against purchased/refunded units and amount actually paid.
- Partial refunds revoke only licenses/activations/subscriptions of the refunded units; full refunds revoke remaining units and mark the payment refunded.
- Partial refunds can be recorded multiple times (`partially_refunded` state accepted); return requests must belong to the same order and cannot be refunded twice.
- Concurrent over-refunds are prevented by row locks in the transaction; failures roll back the refund record.

### Discounts, inventory and expiration
- Discount reservations expire independently of inventory reservations (digital-only and untracked orders included) via `nexora:expire`, with row-locked idempotent processing and chunked queries.
- Paid orders consume their stock/discount reservations exactly once and are never released by expiration.
- Orphaned reservations for deleted orders are released safely.

### Database and migration safety
- Hardening migration now reconciles duplicate legacy carts (merge items by product/plan/variant, cap quantities at 100) before adding unique indexes; null owners remain allowed.
- New migration `2026_12_29_000001_payment_settlement_and_refunds.php`: `payments.ref_id/settlement_error`, unique `(provider, provider_ref)` after duplicate reconciliation, `orders.idempotency_fingerprint`, `refund_items` table; reversible.
- New migration `2026_12_29_000002_add_two_factor_hardening_columns.php`: 2FA confirmation, encrypted recovery codes and replay timestep; widens `two_factor_secret` to text for encrypted values.
- Payment migration widens `payments.status` from 20 to 40 characters for `verified_pending_settlement` (with rollback normalization).
- Upgrade tests use a separate legacy SQLite database populated with duplicate carts/payments and verify rollback/reapply.

### Security and accounts
- **Administrator TOTP two-factor authentication:** enrollment (`/admin/security`), confirmation, recovery codes (hashed, one-time use), replay protection, login challenge, and disable flow requiring password + code. Secrets and recovery codes are encrypted at rest.
- Password changes and password resets invalidate other sessions, rotate remember tokens and revoke API tokens.
- Legacy plaintext license keys: indexed legacy fallback in validation, new `nexora:encrypt-licenses` command (`--dry-run` supported) to encrypt rows and backfill hashes.
- Backup filenames are unique, archives are set to `0640`, and backups are written to a non-public directory.
- Dependency advisories fixed: `egulias/email-validator` 4.0.7, `league/commonmark` 2.12.1, `nesbot/carbon` 3.17.0, `nette/utils` 4.1.7.

### Tests and CI
- Test suite expanded to **116 tests / 797 assertions** covering payment state machine, canonical payments, partial/full refund accounting, discount expiration, cart merging/pricing, checkout idempotency, migration upgrades on legacy data, 2FA, session/token revocation and license encryption.
- CI adds a MariaDB 10.11 job; Browser QA runs on pull requests and covers public/admin pages, five viewports and three themes.
- Release workflow defaults to `v0.2.0` and ships documentation in the production archive.

## v0.2.0-rc.2 — 2026-12-18 (CI-verified release)

- 69 tests / 388 assertions pass on SQLite, MariaDB 10.11.11 and MySQL 8 (CI).
- Composer platform pinned to PHP 8.2.37; lock file regenerated so PHP 8.2 hosts install Symfony/Laravel packages cleanly.
- Hardening migration rollback fixed for MySQL/SQLite: dedicated `user_id` indexes restored before dropping unique constraints; `users.anonymized_at` removed in `down()`.
- CI builds Vite assets before PHP tests and runs PHPUnit directly; Browser QA and Release Packages workflows pass.
- Backup command tests no longer use `RefreshDatabase`, so they run on any configured database driver.
- Source ZIP, production ZIP (with `vendor --no-dev` and compiled assets) and `SHA256SUMS.txt` published as prerelease assets.

## v0.2.0-rc.1 — 2026-12-18 (security, data protection and commerce hardening)

### Security
- Customer ticket queries exclude internal notes; customer replies cannot set `is_internal_note`.
- Private ticket attachment downloads with ownership/permission checks; internal-note attachments are inaccessible to customers.
- SVG uploads rejected; release uploads restricted by configurable extension allowlist with SHA-256 checksum.
- API tokens: explicit ability required per route, empty abilities denied, expiry/revocation enforced, admin token management UI added.
- License keys encrypted at rest with hash lookup (legacy values readable and lazily encrypted on save).
- Trusted proxies must be explicitly configured; wildcard trust removed.
- Public tracking page hides private service details; longer random tracking codes and stricter rate limits.
- Draft/future-scheduled pages and products are no longer publicly accessible.

### Data protection
- Products use soft deletes; deletion archives/unpublishes and never removes licenses, subscriptions or order history. Restore route added.
- Users use soft deletes with personal-data anonymization; orders, invoices, payments, licenses, subscriptions and tickets are preserved.
- Refunds are recorded in a new `refunds` table with amount, reference, confirmer and timestamp.

### Commerce and licensing
- New inventory reservation workflow with row locking, variant stock ownership, overselling prevention and movement before/after values.
- Order state machine prevents arbitrary status jumps and generic cancellation of paid orders.
- Shipping is configurable (flat rate / explicit free shipping / manual quote required); physical bundles are explicit.
- Discount usage is reserved, consumed on payment and released on cancellation.
- One license is issued per purchased digital unit; subscriptions stay synchronized with licenses; `nexora:expire` runs every 15 minutes.
- Payment confirmation and checkout are idempotent.
- Latest-version API is POST-only; license keys never go in query strings.

### Operations
- `nexora:backup` verifies database dumps, fails instead of reporting storage-only success, passes MySQL password via environment, and validates archives.
- Added `nexora:doctor` production readiness check.
- Added CI workflow (SQLite, MySQL 8, Pint, audits, Vite build) and release workflow producing source and production ZIPs with checksums.

## Initial delivery
- Initial commit `d73f6f6`: complete Nexora website and commerce platform.
