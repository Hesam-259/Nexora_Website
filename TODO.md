# TODO — Nexora

## v0.2.2 production-readiness audit and hardening (2026-12-31) — completed and verified locally

- [x] Separate partial refund payment state from fulfillment state; allow shipping and returns after partial refunds; full refund terminal state.
- [x] Idempotent gateway initiation (order lock, reuse/cancel active attempt) and locked verification.
- [x] Duplicate successful payment terminal state (`duplicate_charge`/`manual_review`) with admin resolution workflow and refund linkage via `refunds.payment_id`.
- [x] Refund provider namespace with global unique `(provider, reference)` and migration for legacy duplicates.
- [x] Return request state machine, restock on authorized receipt only, idempotent inventory movement.
- [x] Subscription/license state synchronization and idempotent renewal with `last_renewal_key`.
- [x] Digital-type-first download entitlement; future-dated/fileless/missing-file rejection; channel-scoped latest version; no plaintext license key in validate response.
- [x] TOTP timestep consumption on 2FA disable; optional `NEXORA_REQUIRE_ADMIN_2FA` enforcement and doctor warning.
- [x] Ticket assignment restricted to active eligible staff.
- [x] Upload MIME/extension compatibility, active content and SVG rejection, orphan cleanup; HTML sanitizer URL obfuscation hardening.
- [x] Local HTTP-safe `.env.example` and separate production `.env.production.example`; blocking CI doctor check.
- [x] Dashboard gross/refund/net/partial/full/duplicate/pending/failed metrics.
- [x] New migration `2026_12_31_000002_final_integrity_hardening.php`; fresh migrate/seed and rollback/re-migrate verified on SQLite.
- [x] 176 tests / 1415 assertions pass locally; Pint, Composer validation/audit, npm audit/build, doctor and SQLite backup/restore smoke verified locally.

## Known limitations / follow-ups (documented, not blocking v0.2.2)

- [ ] Live Zarinpal sandbox/production payment has not been executed (no merchant credentials in this environment). Complete the checklist in `docs/architecture/payments.md` before enabling online payments.
- [ ] MySQL/MariaDB and Playwright browser workflows are verified through GitHub Actions CI, not on a local server/browser runtime.
- [ ] `mysqldump`-based backup path requires a host with `mysqldump` and enabled `proc_open()`; only SQLite backup/restore was exercised locally.
- [ ] CSP still needs `'unsafe-eval'` for the standard Alpine.js build and style `'unsafe-inline'` for dynamic style attributes; removing them requires a CSP build of Alpine.js and style refactoring.
- [ ] Customer self-service 2FA and optional email verification are not implemented; admin 2FA enforcement is opt-in via `NEXORA_REQUIRE_ADMIN_2FA`.
- [ ] Automated gateway refund API calls are not implemented; refunds are recorded manually with a confirmed reference.
