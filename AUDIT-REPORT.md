# Nexora Audit Report — v0.2.0-rc.1

Date: 2026-12-18
Branch: `audit/nexora-hardening-release`
Base commit: `d73f6f6728339136d47f0dd878c88d40ecb0a28c`

## 1. Initial state

- Laravel 12, PHP >= 8.2, Blade + Alpine.js + Tailwind CSS 4 + Vite 7, SQLite/MySQL.
- One feature commit (`d73f6f6`) on top of the initial commit.
- Baseline test suite passed: 46 tests, 229 assertions. `pint --test` failed on existing style issues.
- No MySQL server and no browser automation were available in the build VM.

## 2. Findings and remediation

| # | Severity | Finding | Status |
| --- | --- | --- | --- |
| 1 | P0 | Customer ticket view and controller loaded internal support notes (`is_internal_note`). | Fixed — filtered at query level for customers; admin view keeps all notes. |
| 2 | P0 | Ticket attachments had no authorized download workflow and internal-note attachments could leak. | Fixed — private storage download routes for customer (non-internal only, owner check) and staff (permission check). |
| 3 | P0 | Product deletion hard-deleted products and cascaded into licenses, subscriptions and order references. | Fixed — `SoftDeletes` on products, archive/unpublish before delete, restore route, license/order history kept. Plans/variants with order history are deactivated instead of deleted. |
| 4 | P0 | User deletion hard-deleted accounts with cascading financial/support relationships. | Fixed — `SoftDeletes` on users, anonymization of personal fields, sessions/tokens revoked, addresses/wishlist removed; orders, invoices, payments, licenses, subscriptions and tickets preserved. |
| 5 | P1 | Order creation decremented parent product stock only, did not check quantity vs stock, and did not lock rows. | Fixed — `InventoryService` with row locks, active reservations, available-stock calculation, variant-owned stock, commit on payment, release on cancel/expiry. |
| 6 | P1 | Inventory movement before/after values were wrong for variants. | Fixed — service captures before value under lock and stores `stock_before` / `stock_after`. |
| 7 | P1 | `shipping_total` was always zero for physical orders. | Fixed — configurable flat rate / explicit free-shipping flag; otherwise checkout requires a manual shipping quote. Shipping cannot silently be zero. |
| 8 | P1 | Bundles were always forced to be physical. | Fixed — explicit `fulfillment_requires_shipping` override; auto mode treats only hardware/hybrid as physical, bundles are digital unless marked physical. |
| 9 | P1 | Arbitrary order status changes were accepted. | Fixed — validated state machine in `OrderService`; paid/refunded states only through payment/refund flows; paid orders cannot be cancelled generically. |
| 10 | P1 | Payment confirmation was not idempotent. | Fixed — `markPaid` locks the order and returns unchanged if already paid; duplicate verified payments are prevented. |
| 11 | P1 | Return "refunded" status changed the order without a refund record. | Fixed — `RefundService` creates a confirmed `refunds` record with reference, amount, confirmer and timestamp; digital licenses/subscriptions/activations are revoked; order becomes refunded/partially_refunded. |
| 12 | P1 | Discount usage was incremented on unpaid order creation. | Fixed — `discount_reservations` with locked max-use check; consumed on payment; released on cancel/expiry. |
| 13 | P1 | One license was issued per order item regardless of quantity. | Fixed — one license per purchased digital unit; subscriptions are created per issued license. |
| 14 | P1 | Subscriptions and licenses could drift out of sync; no scheduled expiration. | Fixed — `nexora:expire` scheduled every 15 minutes; renewals update both records transactionally; admin changes sync both. |
| 15 | P1 | API tokens with empty/null abilities were treated as unrestricted; no management UI; license key in GET query. | Fixed — routes declare required ability; empty/null abilities denied; expired/revoked tokens rejected; admin token UI with one-time secret display, scopes, expiry and revocation; latest-version is POST-only. |
| 16 | P1 | License keys stored in plaintext. | Fixed for new/changed keys — encrypted at rest with `enc:` prefix and SHA-256 lookup hash; migration backfills hashes; legacy plaintext remains readable and is re-encrypted on save. |
| 17 | P1 | Concurrent device activation could exceed device limit. | Fixed — transaction + `lockForUpdate` on license and active activations. |
| 18 | P1 | Backup command reported success when MySQL dump was missing/failed; password passed on command line. | Fixed — checks ZipArchive/proc_open/mysqldump, passes password via environment, validates dump and archive contents, returns failure, cleans temp files. |
| 19 | P1 | Wildcard proxy trust. | Fixed — `TRUSTED_PROXIES` must list explicit IPs/CIDRs; empty means no proxy trust; wildcard is ignored. |
| 20 | P1 | Draft and future-scheduled pages/products could be opened publicly. | Fixed — public routes require published status and due `published_at`; drafts/scheduled records only via protected admin preview. |
| 21 | P1 | Uploads: SVG allowed, releases accepted any extension. | Fixed — SVG rejected everywhere; release uploads restricted to configurable extension allowlist; SHA-256 checksum stored; files stay on private disk. |
| 22 | P1 | Public tracking exposed service request name and internal event details; short codes. | Fixed — longer random codes, lower rate limit, public track page shows status/type/date only and hides contact, quote and internal history. |
| 23 | P2 | Missing audit entries for several admin writes (images, plans, variants, versions, media updates, section reorder). | Fixed for listed actions. |
| 24 | P2 | Page-section changes did not invalidate cached homepage. | Fixed — model events clear page/home cache keys. |
| 25 | P2 | Carts lacked uniqueness on user/session; guest merge did not cap quantity. | Fixed — unique indexes, safe firstOrCreate race fallback, merge capped at 100. |
| 26 | P2 | Duplicate orders from double submit/retries. | Fixed — idempotency key on checkout and unique `[user_id, idempotency_key]`. |
| 27 | P2 | CSP allowed embeddings and broad sources. | Partially improved — `object-src 'none'` added; `unsafe-inline`/`unsafe-eval` remain because Alpine.js and inline theme bootstrap need them. See limitations. |
| 28 | P2 | Production readiness check missing. | Added `php artisan nexora:doctor` (reports dangerous config without printing secrets). |

## 3. Migrations added

`database/migrations/2026_12_18_000001_add_hardening_columns_and_tables.php`

- `products`: `deleted_at`, `fulfillment_requires_shipping`, `is_returnable`.
- `users`: `deleted_at`, `anonymized_at`.
- `licenses`: wider encrypted key column, `license_key_hash` unique + backfill.
- `carts`: unique `user_id`, unique `session_id`.
- `orders`: `shipping_method`, `idempotency_key` unique per user.
- `inventory_movements`: `stock_before`, `stock_after`.
- `product_versions`: `checksum_sha256`.
- `api_tokens`: `revoked_at`.
- New tables: `inventory_reservations`, `discount_reservations`, `refunds`.

## 4. Test results (recorded in this VM)

| Command | Result |
| --- | --- |
| `php artisan test` | 69 passed, 388 assertions (SQLite in-memory) |
| `composer validate --strict` | valid |
| `composer audit` | 0 advisories |
| `vendor/bin/pint --test` | pass |
| `npm run build` | success |
| `npm audit` | 0 vulnerabilities |
| `php artisan migrate:fresh --seed --force` | success on SQLite |
| MariaDB 10.11.11 local server | `migrate:fresh --seed`, `migrate:rollback --step=1`, `migrate` pass; `vendor/bin/phpunit` 69 passed / 388 assertions |
| GitHub Actions CI | success on commit `8a1bb50` (PHP 8.2 SQLite, PHP 8.3 MySQL 8, frontend build/audit) |
| GitHub Actions Browser QA | success (Playwright smoke, theme switch, 390px mobile overflow, console/network capture); screenshots saved as workflow artifact |
| GitHub Actions Release packages | success; source ZIP, production ZIP and SHA256SUMS published |

CI also found and we fixed: the lock file required PHP 8.4 (Symfony 8) despite the PHP 8.2 target; @vite views needed a built manifest before PHP tests; MySQL rollback failed while dropping an index used by a foreign key; `users.anonymized_at` was not removed in `down()`; backup tests wrongly used `RefreshDatabase`.

Not executed: real payment gateway/SMS/SMTP delivery, `mysqldump` backup against a live host, two-factor authentication, optional email verification. Manual screenshot review and broad theme/responsive visual inspection across all admin screens remain open. These are documented limitations.
