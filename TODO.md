# Nexora — TODO

Status legend: `[x]` done and verified, `[ ]` not done / not verified.

## Audit remediation (2026-12-18)
- [x] P0 internal support notes hidden from customers at query level + tests
- [x] P0 authorized private ticket attachment downloads (customer/admin) + internal attachment denial
- [x] P0 safe product lifecycle: soft delete, archive, restore; licenses/orders preserved
- [x] P0 safe user deletion: soft delete, anonymization, financial/license history preserved
- [x] P1 inventory service: variant stock ownership, row locks, reservations, availability, movement before/after
- [x] P1 overselling prevention and checkout re-validation
- [x] P1 configurable shipping (flat rate / explicit free shipping / manual quote required)
- [x] P1 digital bundle fulfillment is not forced physical
- [x] P1 validated order state machine
- [x] P1 idempotent payment confirmation and checkout idempotency key
- [x] P1 unified refund service with persisted refund records and digital entitlement revocation
- [x] P1 discount reservations consumed on payment and released on cancellation
- [x] P1 one license issued per purchased software unit
- [x] P1 subscription/license synchronization + scheduled `nexora:expire`
- [x] P1 API token abilities required, expired/revoked rejected, admin token management UI
- [x] P1 license key encryption at rest + hash lookup (legacy keys still readable)
- [x] P1 concurrent activation locked
- [x] P1 backup command fails on incomplete DB backup; password via environment; archive verified
- [x] P1 explicit trusted proxies only (no wildcard)
- [x] P1 published/due scope enforced for public page and product routes
- [x] P1 SVG uploads rejected; release upload extension allowlist + checksum
- [x] P1 tracking privacy and longer random tracking codes
- [x] P2 audit log additions for product media/plans/variants/versions, media and page section actions
- [x] P2 CMS cache invalidation for page sections
- [x] P2 cart uniqueness and guest merge quantity cap
- [x] P2 `nexora:doctor` production readiness check
- [x] CI workflow (PHP 8.2 SQLite, PHP 8.3 MySQL 8, frontend build/audit)
- [x] Release workflow + local `scripts/build-release.sh` for source and production ZIPs
- [x] Documentation refreshed (README, AUDIT-REPORT, SECURITY, TESTING, DATABASE, DEPLOYMENT, BACKUP-RESTORE, CHANGELOG, RELEASE)

## Verification performed
- [x] `php artisan test` — 69 passed, 388 assertions (SQLite in-memory)
- [x] `vendor/bin/phpunit` — 69 passed, 388 assertions on MariaDB 10.11.11 (local binary, port 3307) and SQLite
- [x] MariaDB rollback test: `migrate:fresh --seed`, `migrate:rollback --step=1`, `migrate` all pass
- [x] `vendor/bin/pint --test`
- [x] `composer validate --strict` and `composer audit`
- [x] `npm ci`, `npm run build`, `npm audit`
- [x] `php artisan migrate:fresh --seed --force` on SQLite
- [x] `php artisan nexora:doctor`
- [x] GitHub Actions on commit `8a1bb50`: CI (SQLite, MySQL 8, Pint/audit, Vite build) success; Browser QA success; Release packages success
- [x] Production ZIP extracted and validated locally: `key:generate`, `migrate:fresh --seed`, 241 routes, `nexora:doctor`

## Not verified / remaining limitations
- [ ] Manual visual review of screenshots across 360/390/430/768/1024/1366/1920 px and every admin page; the automated Playwright smoke run passed but its screenshots were not manually inspected
- [ ] Real MySQL 8 server was tested only in GitHub Actions CI (job passed); local runtime verification used MariaDB 10.11.11
- [ ] Two-factor authentication (TOTP enrollment, recovery codes, login challenge) — schema fields exist only
- [ ] Optional email verification workflow (kept disabled; no SMTP credentials)
- [ ] Live/sandbox payment gateway test (Zarinpal remains disabled without credentials)
- [ ] Real SMS/SMTP delivery (log drivers only)
- [ ] `mysqldump` backup run against a real MySQL host
- [ ] CSP nonce/hash migration to remove `'unsafe-inline'` / `'unsafe-eval'` (Alpine.js runtime requires eval in current setup)
- [ ] Legacy plaintext license keys are re-encrypted lazily on save; run a maintenance pass on production data if immediate encryption is required
