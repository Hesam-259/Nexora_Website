# Nexora — TODO

Status legend: `[x]` done and verified, `[ ]` not done / not verified.

## v0.2.0 final hardening (2026-12-29)
- [x] Payment state machine: gateway verification (`verified_pending_settlement`) separated from settlement (`verified`); success only after commit; retry via callback and `nexora:expire`
- [x] Canonical payment record per attempt; `provider_ref`/`ref_id` separated; unique provider reference with legacy duplicate reconciliation
- [x] Late verified callbacks on cancelled/unpayable orders flagged for manual review, never mark order paid
- [x] Checkout idempotency race handled safely; fingerprint binds key to checkout data
- [x] Cart merge matches product/plan/variant exactly; stock validation on quantity update
- [x] Cart summary uses canonical DB prices, reports price changes and unavailable items; deleted product view crash fixed
- [x] Item-level refund accounting (`refund_items`); partial refunds revoke only refunded units; over-refund/return-owner/duplicate-return guards
- [x] Discount reservations expire independently of inventory for digital/untracked orders; paid reservations consumed once, never released
- [x] Legacy cart duplicate reconciliation in hardening migration; upgrade/rollback tests with duplicate legacy data
- [x] Administrator TOTP two-factor authentication (enrollment, confirmation, recovery codes, replay protection, login challenge, disable) with encrypted secrets
- [x] Password change/reset invalidates other/all sessions, rotates remember token and revokes API tokens
- [x] Legacy plaintext license encryption command (`nexora:encrypt-licenses`, `--dry-run`) and indexed legacy validation fallback
- [x] Backup archive unique filenames and `0640` permissions
- [x] Dependency advisories resolved (`egulias/email-validator`, `league/commonmark`, `nesbot/carbon`, `nette/utils`)
- [x] CI adds MariaDB 10.11 job; Browser QA runs on pull requests; release workflow defaults to v0.2.0
- [x] Documentation refreshed (README, AUDIT-REPORT, CHANGELOG, TESTING, SECURITY, DEPLOYMENT, BACKUP-RESTORE, DATABASE, RELEASE)

## Verification performed locally (v0.2.0)
- [x] `vendor/bin/phpunit` — **116 passed, 797 assertions** (SQLite in-memory)
- [x] `vendor/bin/pint --test` — PASS (207 files)
- [x] `composer validate --strict` — valid
- [x] `composer audit` / `--no-dev` — no advisories
- [x] `npm run build` — success; `npm audit` — 0 vulnerabilities
- [x] `php artisan migrate:fresh --seed --force` on SQLite file
- [x] `php artisan route:list` — 247 routes
- [x] `php artisan nexora:doctor` — exit 0 with expected warnings on sample production env
- [x] `php artisan nexora:backup` (SQLite) — verified archive, mode 0640
- [x] Disposable restore test: extracted archive, verified DB table counts, booted app, 18/18 public HTTP smoke URLs returned 200
- [x] Legacy migration upgrade/rollback/reapply tests (duplicate carts and duplicate verified payments)

## CI verification (code commit `551aa70`, PR #1)
- [x] GitHub Actions SQLite job — PASS
- [x] GitHub Actions MySQL 8 / PHP 8.3 job (migrate, rollback, re-migrate, routes, full tests) — PASS
- [x] GitHub Actions MariaDB 10.11 / PHP 8.3 job — PASS
- [x] GitHub Actions frontend build/audit — PASS
- [x] GitHub Actions Playwright browser QA — PASS, 92 screenshots across 5 viewports, 3 themes, public/customer/admin pages, 0 errors
- [x] Screenshots manually inspected for home/dark/light/nexora, products, cart, login, customer dashboard, admin dashboard, admin orders (mobile), admin security

## Not verified / remaining limitations
- [ ] Live/sandbox Zarinpal payment not completed (no merchant credentials; online payments disabled by default). State machine is covered by HTTP-faked integration tests.
- [ ] Real SMS/SMTP delivery not tested (log drivers; disabled by default).
- [ ] `mysqldump` backup path not run against a live MySQL host (SQLite backup/restore verified locally).
- [ ] CSP still needs `'unsafe-inline'`/`'unsafe-eval'` for Alpine.js and inline theme bootstrap; removing them requires a CSP build and nonce migration.
- [ ] Optional email verification remains disabled (no SMTP credentials).
- [ ] Production databases with legacy plaintext license keys should run `php artisan nexora:encrypt-licenses` (with a DB backup first).
