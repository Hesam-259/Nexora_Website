# Licensing and downloads

## License lifecycle

- **Issuance:** on payment fulfilment (`LicenseService::createForOrderItem`) for order items whose product type is `software`, `digital`, `hybrid` or `bundle`. A license is also issued for free products/orders. Administrators can issue a license manually from `/admin/licenses` (logged in the audit trail).
- **Key format:** `NXR-XXXX-XXXX-XXXX-XXXX` using uppercase letters/digits excluding ambiguous characters, generated with `random_int` and uniqueness-checked.
- **Type and expiry:**
  - price type `subscription` → `type=subscription`, `expires_at = now + duration_days` (from plan) or the billing-interval days (`monthly=30`, `quarterly=90`, `semiannual=180`, `annual=365`, default 30).
  - otherwise `type=lifetime`, `expires_at = null`.
- **Default activation limit:** 2 devices unless a different limit is passed or set by an admin (1–100).
- **Status values:** `active`, `suspended`, `revoked`, `expired`. `License::isValid()` = active and (no expiry or expiry in the future). Staff can change status, expiry, activation limit, notes and extend (`renew_days`).
- **Subscriptions:** a `subscriptions` row is created when fulfilment produces a subscription-price license (`user_id`, `product_id`, `plan_id`, `license_id`, `order_id`, `status=active`, `starts_at`, `ends_at`, `price`, `billing_interval`, `auto_renew`). Admin can set status, toggle auto-renew or extend by N days (which also extends the linked license; cancelling revokes the linked license).

## Activation and validation (`LicenseService`)

- **validate(key, productSlug?):** returns `{valid, reason?, message?, license?}`. Reasons include `not_found`, `product_mismatch`, `status_<status>`, `expired`. Valid response includes product slug, type, expiry, max activations and active activation count.
- **activate(key, deviceId, deviceName?, os?, ip?):**
  - validates the license first (returns `activated=false` with the same reason on failure);
  - re-activating the same active `device_id` refreshes `last_seen_at`/`ip` (idempotent);
  - if active (non-deactivated) activations ≥ `max_activations`, returns `{valid:false, activated:false, reason:'activation_limit'}`;
  - otherwise creates/revives the activation (`activated_at`, `last_seen_at`, `deactivated_at=null`).
- **deactivate(key, deviceId):** marks the active activation's `deactivated_at` (frees a slot); returns `reason:'not_activated'` when none.
- Customers can deactivate their own devices from `/dashboard/licenses`; staff from `/admin/licenses/{license}`. Both actions are logged.

## Machine API

See [api.md](api.md). Summary:

- `POST /api/v1/licenses/validate` `{license_key, product?}`
- `POST /api/v1/licenses/activate` `{license_key, device_id, device_name?, os?, product?}`
- `POST /api/v1/licenses/deactivate` `{license_key, device_id}`
- `GET /api/v1/products/{slug}/latest-version?license_key=...`

All require `Authorization: Bearer <token>` and return JSON. `activate` returns HTTP 200 on success and 422 when invalid/limit reached; `latest-version` returns 403 for an invalid/mismatched license and 404 when no release exists.

## Downloads

- Release files are stored on the disk configured in `nexora.releases.disk` (default `local` = `storage/app/private`), never under the public web root. Admin uploads go through `Admin\ProductController` (size limit from `nexora.releases.max_kb`).
- `GET /dashboard/downloads/{version}/file` (`DownloadController@download`, throttled 30/min) is allowed when:
  1. the product is published and not archived,
  2. the version has a `file_path` and the file exists on the disk, and
  3. the product is free, **or** the customer has an active, valid (`isValid()`) license for that product.
  Paid orders with `download_access` make the product visible in the download center; license check still governs file access.
- Successful downloads increment `downloads_count`. Responses are file downloads with a safe filename; missing files return 404.
- The customer download center (`/dashboard/downloads`) lists accessible products, non-deprecated versions with channel/latest badges, release notes and system requirements; it shows a "license not active" badge for paid products without an active license.

## Tests covering this area

- `tests/Feature/LicenseApiTest.php` — token requirement, validation results, product mismatch, revoked/expired, activation idempotence and limits, deactivation, latest version authorization.
- `tests/Feature/DownloadSecurityTest.php` — guest redirect, 403 without license, allowed download with attachment header and counter, other customer 403, expired subscription 403, free product allowed.
- `tests/Feature/CommerceTest.php` — license issued only after verified payment; free order fulfilment.

## Not implemented / limits

- Offline license files or signed activation tokens; activation is online through the API or admin/customer panels.
- Automatic expiry job: expired licenses are evaluated dynamically (`isValid()` / `validate()`); a scheduled status flip to `expired` is not present (the UI and API treat past-expiry licenses as invalid regardless of the stored status).
- Device fingerprinting beyond the client-supplied `device_id`.


## v0.2.2 subscription/license state and release channels

- Subscription synchronization: `pending` suspends the linked license; `cancelled` revokes it; `expired` expires it; `active` with `ends_at` in the past expires it. Reactivating an expired subscription requires extending `ends_at` into the future. Renewal extends from the existing future `ends_at` (or now when expired) and is idempotent through a hidden `renewal_key` stored in `subscriptions.last_renewal_key`; cancelled/revoked subscriptions cannot be renewed.
- License validation no longer returns the plaintext license key; clients already possess the key they sent. Product, expiry, revocation and activation-limit checks remain enforced.
- Downloadable releases must be published (`published_at` null or past), non-deprecated, have a non-empty safe path and an existing file on the private disk. `latest-version` accepts `channel=stable|beta` (default `stable`) and returns only versions of that channel; `is_latest` is scoped per product+channel in admin so beta releases cannot overwrite stable.
- MVP download entitlement requires a digital product type (`software`, `digital`, `hybrid`, `bundle`); hybrid/bundle paid items follow the paid-item + license rule. Free physical products never receive software downloads.
