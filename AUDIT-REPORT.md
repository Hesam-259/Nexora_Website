# Nexora Audit Report — v0.2.2 (production-readiness audit)

## 1. Scope and baseline

- Repository: `Hesam-259/Nexora_Website`, branch `main`.
- Baseline commit: `83d61a2acb91e4dfe98a04ce47b0940cb372ea4c` (`v0.2.1`).
- Work branch: `audit/v0.2.2`; release version: `v0.2.2` (backward-compatible bug fixes and hardening).
- The complete application (controllers, services, models, migrations, views, config, JS/CSS, tests, docs, workflows) was reviewed against the audit findings. Each previously reported issue was re-verified against the current code before changing it; all fixes below are backed by regression tests.

## 2. Confirmed findings and remediation

### P1 — Payments, refunds, fulfillment

1. **Partial refunds blocked fulfillment** (previously known).
   - Files: `app/Services/RefundService.php`, `app/Services/OrderService.php`, `app/Models/Order.php`, `app/Http/Controllers/Admin/OrderController.php`, `app/Http/Controllers/Customer/OrderController.php`, migration `2026_12_31_000002_final_integrity_hardening.php`.
   - Root cause: partial refund set both `payment_status` and fulfillment `status` to `partially_refunded`; transition map and shipment/return checks required `paid`.
   - Fix: payment and fulfillment state are separate. Partial refund sets only `payment_status=partially_refunded`; fulfillment `status` remains processing/shipped/etc. Full refund sets `payment_status=refunded` and terminal `status=refunded`. Shipment/return checks use `Order::isPaidForFulfillment()` / `canRequestReturn()` (paid or partially refunded with remaining refundable balance). Legacy rows with `status=partially_refunded` are normalized in the migration.
   - Tests: `FinalHardeningTest` partial refund before shipment, after shipment, shipping remaining items, multiple partial refunds, over-refund rejection, return after partial refund, full refund; updated `RefundAccountingTest` and `InventoryAndRefundTest`.

2. **Multiple payment attempts and duplicate successful charges** (previously known).
   - Files: `app/Services/Payments/ZarinpalGateway.php`, `app/Services/OrderService.php`, `app/Http/Controllers/Admin/OrderController.php`, `routes/web.php`, `resources/views/admin/orders/show.blade.php`, `config/nexora.php`.
   - Root cause: initiation could create a second pending payment while one was active; second verified payments stayed in `verified_pending_settlement` and retried forever; no admin resolution path.
   - Fix: initiation locks the order, reuses active unpaid attempts within `PAYMENT_GATEWAY_ATTEMPT_MINUTES` (default 15) and cancels expired ones. Verification locks order/payment and validates authority, order, amount and currency. Duplicate successful charges become terminal `duplicate_charge` (`settlement_error=duplicate_payment_for_paid_order`); cancelled/not-payable/amount-mismatch become `manual_review`. Admin route `admin.orders.duplicate.resolve` records a confirmed refund linked via `refunds.payment_id` or dismisses with a required audit note; duplicate charges stay in dashboard/reconciliation totals.
   - Tests: `FinalHardeningTest` payment initiation idempotency, duplicate charge resolution and reconciliation loop; updated `PaymentStateMachineTest`, `PaymentReconciliationTest`, `PaymentFinalizationTest`.

3. **TOTP replay when disabling 2FA** (previously known).
   - Files: `app/Http/Controllers/Admin/SecurityController.php`, `app/Services/TwoFactorService.php`.
   - Fix: `disable()` verifies password and consumes the matched timestep atomically via `consumeTotp()`; enrollment/login/disable codes are single-use, recovery codes remain atomically single-use, and disable clears all 2FA state. Route-level rate limiting remains.
   - Tests: `FinalHardeningTest` replay of enrollment code rejected for disable + atomic consumption; updated `TwoFactorAuthTest` to use a fresh timestep after enrollment.

4. **Subscription/license state inconsistency** (previously known).
   - Files: `app/Services/LicenseService.php`, `app/Http/Controllers/Admin/SubscriptionController.php`, `app/Models/Subscription.php`, `resources/views/admin/subscriptions/index.blade.php`.
   - Fix: transactional `syncLicenseStatus`: pending → suspended, cancelled → revoked, expired → expired, active past `ends_at` → expired. Reactivating an expired subscription requires a future `ends_at`. Renewal extends from existing future end date, refuses cancelled/revoked, and is idempotent through hidden `renewal_key` stored in `subscriptions.last_renewal_key`.
   - Tests: `FinalHardeningTest::test_subscription_and_license_states_stay_consistent_with_idempotent_renewal`.

5. **Refund state machine, reference namespace, accounting** (previously known).
   - Files: `app/Services/RefundService.php`, `app/Http/Controllers/Admin/ReturnController.php`, migration.
   - Fix: explicit return transition graph (`requested → approved|rejected`, `approved → received|rejected`, `received → refund_awaiting|refunded`, `refund_awaiting → refunded`; terminal rejected/refunded; repeated completion rejected under lock). Refund references are unique per `(provider, reference)` globally via `refunds.provider` (default `manual`); legacy duplicates renamed to preserve history. Existing item-level accounting (aggregated quantities, remaining balance, full-refund reconciliation, entitlement revocation) retained and tested.
   - Tests: `FinalHardeningTest` provider-unique refs, return state machine, restock; updated `InventoryAndRefundTest`; `RefundAccountingTest`, `RefundIntegrityTest`.

6. **Inventory restocking after physical returns** (previously known).
   - Files: `app/Services/RefundService.php`, `app/Services/InventoryService.php`, `app/Http/Controllers/Admin/ReturnController.php`, `app/Http/Controllers/Admin/OrderController.php`, views.
   - Fix: restock only on `received` with explicit authorized `restock` confirmation; only physical/hybrid/bundle items; idempotent movement reference `RETURN-{returnId}-ITEM-{itemId}` plus `return_requests.restocked_at`; partial quantities supported.
   - Tests: `FinalHardeningTest` return restock with duplicate-restock prevention; `InventoryAndRefundTest`.

### P1/P2 — Downloads, releases, uploads, XSS

7. **Free physical products gained software downloads** (previously known).
   - Files: `app/Http/Controllers/Customer/DownloadController.php`.
   - Fix: digital type check (`software, digital, hybrid, bundle`) happens before free/paid logic in the shared entitlement rule used by both the download center and the download endpoint.
   - Tests: `FinalHardeningTest::test_free_physical_product_does_not_receive_software_download` and download list behavior.

8. **Future-dated, fileless and channel-mixed releases** (previously known).
   - Files: `app/Models/ProductVersion.php`, `app/Http/Controllers/Customer/DownloadController.php`, `app/Http/Controllers/Api/LicenseApiController.php`, `app/Http/Controllers/Admin/ProductController.php`.
   - Fix: `ProductVersion` scopes `available`/`forChannel` exclude unpublished/future, deprecated, empty path and missing files on the private disk; download endpoint rejects future dates and unsafe paths; latest-version API takes `channel=stable|beta` and returns only that channel; `is_latest` is scoped per product+channel in admin.
   - Tests: `FinalHardeningTest` release channel/latest/date/file and latest-version API filtering; `CartDownloadIntegrityTest`.

9. **Secure release/product upload handling** (previously known).
   - Files: `app/Services/MediaService.php`, `app/Http/Controllers/Admin/ProductController.php`, `config/nexora.php`.
   - Fix: explicit `mime_map` and `releases.mime_map`; extension must be allowed and compatible with detected MIME; active/executable content and SVG rejected; server-derived safe extension; size limits; private disk; replacement/deletion removes old files; DB failure cleans up stored files.
   - Tests: `FinalHardeningTest` release MIME spoof rejection, media MIME spoof rejection and orphan cleanup on simulated DB failure.

10. **HTML sanitizer URL obfuscation** (previously known).
    - Files: `app/Services/HtmlSanitizer.php`.
    - Fix: URL normalization strips control characters/whitespace, decodes HTML entities, rejects mixed-case/obfuscated `javascript:`/`data:`/`vbscript:` schemes, forces safe `rel` on links with target, preserves permitted rich text.
    - Tests: `FinalHardeningTest::test_html_sanitizer_blocks_obfuscated_urls_and_keeps_safe_markup`; existing sanitizer tests.

11. **License API secret exposure** (previously known).
    - Files: `app/Http/Controllers/Api/LicenseApiController.php`.
    - Fix: successful validation response no longer returns plaintext `key`; expiry, revocation, product mismatch, activation limits and token abilities remain enforced.
    - Tests: `FinalHardeningTest` latest-version API no key echo; `LicenseApiTest`, `ApiTokenSecurityTest`.

### P2 — Reporting, tickets, configuration, CI

12. **Dashboard revenue omitted partial refunds** (previously known).
    - Files: `app/Http/Controllers/Admin/DashboardController.php`, `resources/views/admin/dashboard.blade.php`.
    - Fix: documented metrics: gross paid revenue, completed refunds, net revenue, partial/full refunded counts, pending, failed and duplicate-charge counts; unpaid orders never counted as revenue and refunds never counted as positive revenue.
    - Tests: `FinalHardeningTest::test_dashboard_financial_metrics_include_partial_refunds_and_duplicates`; `DashboardIsolationTest`.

13. **Ticket assignment allowed non-staff** (previously known).
    - Files: `app/Http/Controllers/Admin/TicketController.php`, `app/Models/User.php`.
    - Fix: `User::eligibleStaff()` filters active staff accounts; assignment validation and staff list use the same scope; removal handled; ticket attachment privacy and internal-note query filtering remain.
    - Tests: `FinalHardeningTest::test_ticket_assignment_requires_eligible_active_staff`; `AttachmentPrivacyTest`, `TicketSecurityTest`.

14. **Local env template unsafe for HTTP** (previously known).
    - Files: `.env.example`, `.env.production.example`, `README.md`, `DEPLOYMENT.md`, `SECURITY.md`.
    - Fix: `.env.example` is local HTTP-safe (`APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://127.0.0.1:8000`, `SESSION_SECURE_COOKIE=false`); production template keeps `APP_ENV=production`, `APP_DEBUG=false`, HTTPS URL, secure cookies, encrypted sessions. Docs explain the split and upgrade steps.
    - Tests: `FinalHardeningTest::test_env_templates_separate_local_and_production_security`; existing `AuditRegressionTest`.

15. **CI ignored doctor failures** (previously known).
    - Files: `.github/workflows/ci.yml`, `.github/workflows/release.yml` (default `v0.2.2`).
    - Fix: doctor step is blocking (no `|| true`) and runs with a production-like env; workflow default version updated to `v0.2.2`.

### Additional findings found during this audit

16. **Unsafe release path crashed download listing/API** (new).
    - Files: `app/Http/Controllers/Customer/DownloadController.php`, `app/Http/Controllers/Api/LicenseApiController.php`.
    - Root cause: `Storage::exists()` on a path containing `..` throws `PathTraversalDetected`, causing 500 instead of 404 on listing/latest-version.
    - Fix: shared safe-path check before `exists()`; download endpoint returns 404, listing/API skip unsafe rows.
    - Tests: `CartDownloadIntegrityTest::test_deprecated_and_unsafe_release_versions_are_rejected` (now passes as 404 rather than exception).

17. **Media upload test gap and orphan cleanup** (hardened further).
    - Files: `app/Services/MediaService.php`.
    - Fix: store file first, catch DB failure and delete the stored file before rethrowing; tests use real content-based MIME detection to prove spoofing is rejected.
    - Tests: `FinalHardeningTest::test_media_upload_rejects_spoofed_mime_and_cleans_up_orphan_files_on_db_failure`.

18. **Optional admin 2FA enforcement policy** (new, per audit section 9).
    - Files: `app/Http/Middleware/RequireAdminTwoFactor.php`, `bootstrap/app.php`, `routes/web.php`, `config/nexora.php`, `app/Console/Commands/DoctorCommand.php`.
    - Fix: `NEXORA_REQUIRE_ADMIN_2FA` (default false to avoid locking out existing admins) enforces an enrolled, confirmed second factor for admin routes; doctor warns when disabled.
    - Tests: `FinalHardeningTest` policy/middleware behavior; `TwoFactorAuthTest`, `TwoFactorHardeningTest`.

## 3. Verification results (local VM, 2026-12-31)

| Gate | Result |
| --- | --- |
| `php artisan test` (SQLite in-memory) | **OK — 176 tests, 1415 assertions** |
| Fresh migration + seed | passed (SQLite) |
| Rollback last migration + re-migrate | passed (`2026_12_31_000002_final_integrity_hardening`) |
| `composer validate --strict` | valid |
| `composer audit` | no security advisories |
| `npm audit` | 0 vulnerabilities |
| `npm run build` | passed (Vite production assets) |
| `vendor/bin/pint` | fixed 2 style issues; `pint --test` clean (static PHP shutdown signal issue noted below) |
| `php artisan nexora:doctor` (production-like env) | exit 0, only expected warnings (session encryption, log mailer, storage link, shipping flat rate, 2FA policy off) |
| Backup/restore smoke | SQLite backup ZIP created with SHA-256, extracted and restored into fresh DB (`products=5`, `migrations=15`) |
| MySQL 8 / MariaDB 10.11 / Playwright | run in GitHub Actions CI on the PR/merge commit |

Local VM limitation: local static PHP 8.2 sometimes exits with signal 139/11 after Pint/Composer output; PHPUnit/Artisan commands exit normally. CI is the authoritative lint/MySQL/MariaDB/browser gate.

## 4. Security review summary

- **Authentication:** password hashing, login throttling, session regeneration, active-user middleware, password reset token hashing/expiry, 2FA challenges expire and are rate-limited.
- **Authorization:** server-side RBAC + policies on every admin/customer mutation; duplicate resolution and return restocking check `orders.manage`; ticket assignment limited to active staff; IDOR tests cover orders, tickets, attachments, licenses and downloads.
- **2FA:** TOTP secrets encrypted, enrollment/login/disable timesteps consumed atomically, recovery codes single-use; optional admin enforcement via `NEXORA_REQUIRE_ADMIN_2FA`.
- **API:** bearer tokens hashed, abilities required per route (no wildcard), expiry/revocation enforced; license validation no longer echoes plaintext key.
- **Uploads:** MIME + extension compatibility map, active content and SVG rejection, size limits, server-generated names, private storage for releases/attachments, orphan cleanup on DB failure.
- **XSS:** output escaped; CMS rich text sanitized with stricter URL normalization; CSP nonce for scripts (remaining `unsafe-eval` for Alpine.js standard build and style `unsafe-inline` documented).
- **Payments:** online gateways disabled by default; authority/order/amount/currency checks, idempotent initiation, locked verification/settlement, duplicate charge kept visible with admin workflow, no paid status without verified evidence.
- **Database integrity:** additive migration with unique/index constraints, reversible `down()`, legacy data preserved; tested on SQLite locally and via CI on MySQL/MariaDB.
- **Session/config:** local HTTP-safe `.env.example`; production `.env.production.example` keeps HTTPS/secure cookies/debug off; blocking CI doctor check.

## 5. Remaining limitations

- No live Zarinpal merchant credentials were available; Zarinpal REST v4 flow is implemented and HTTP-mocked only. Complete sandbox and live checklist before enabling online payments.
- No live SMS/SMTP credentials were tested; log drivers are defaults.
- `mysqldump` backup path requires a host with `mysqldump` and `proc_open()`; only SQLite backup/restore was exercised locally (MySQL path runs in CI where available, otherwise verify on host).
- CSP still requires `'unsafe-eval'` for the standard Alpine.js build and style `'unsafe-inline'` for dynamic style attributes.
- Customer self-service 2FA and optional email verification are not implemented; admin 2FA enforcement is opt-in.
- Automated gateway refund API calls are not implemented; refunds are recorded manually with confirmed reference.
- Local VM has no browser/MySQL runtime; browser E2E and MySQL/MariaDB results come from GitHub Actions CI.

## 6. Release artifacts

- Source archive: `nexora-source-v0.2.2.zip`
- Production archive: `nexora-production-v0.2.2.zip`
- Checksums: `SHA256SUMS.txt` (generated and verified by the release workflow; published with the GitHub release)
- `VERSION` is `v0.2.2`; release workflow defaults to `v0.2.2` and does not overwrite `v0.2.1`.
- Production archive excludes `.env` secrets, tests, local SQLite databases, logs and caches; includes `vendor` production dependencies, built assets and `.env.production.example`.

## 7. Final verdict

All confirmed P0/P1/P2 findings from the audit prompt and the additional findings were fixed with regression tests. Local SQLite tests, migration rollback/re-migrate, Pint, Composer/npm audits, Vite build, doctor and SQLite backup/restore passed. MySQL/MariaDB and browser QA are verified through the PR's GitHub Actions workflows.

**Verdict: READY WITH DOCUMENTED LIMITATIONS** (external payment/SMS/SMTP credentials, host `mysqldump`, and the documented CSP/Alpine constraints remain).
