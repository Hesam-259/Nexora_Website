# Changelog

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
- Refunds are recorded in a new `refunds` table with amount, reference, confirmer and timestamp; digital entitlements are revoked.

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

### Tests
- 69 tests / 388 assertions passing on SQLite in-memory.

## Initial delivery
- Initial commit `d73f6f6`: complete Nexora website and commerce platform.
