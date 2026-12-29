# Changelog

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
