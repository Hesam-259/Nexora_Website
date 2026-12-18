# Machine API (v1)

Base URL: `/api/v1`. All responses are JSON. All endpoints except health require a bearer token.

## Authentication

```
Authorization: Bearer <plain-token>
```

- Tokens are stored in `api_tokens` as `token_hash = sha256(plain-token)`; the plain value is shown only once when created and cannot be recovered. Create tokens via the database/model (e.g. a tinker command) or a future admin screen; there is no public token endpoint.
- `VerifyApiToken` middleware (`api.token`) checks the token hash, `expires_at`, optional `abilities` (empty abilities or `*` = all) and updates `last_used_at`. Missing/invalid token → HTTP 401 JSON `{ok:false, message}`.
- Rate limit: 60 requests/minute per client (`throttle:60,1`).

Example token creation (server console):

```php
App\Models\ApiToken::create([
    'user_id' => 1,
    'name' => 'Installer token',
    'token_hash' => hash('sha256', 'PASTE-A-LONG-RANDOM-SECRET'),
    'abilities' => ['*'],
]);
```

## Endpoints

### `GET /api/v1/health`
No auth. → `200 {"ok": true, "version": "v1"}`.

### `POST /api/v1/licenses/validate`
Body: `license_key` (required, string), `product` (optional, product slug).

→ `200` with `valid: true` and `license: {key, product, type, expires_at, max_activations, activations}`; or `valid: false` with `reason` (`not_found`, `product_mismatch`, `status_revoked|suspended|expired`, `expired`) and a Persian `message`.

### `POST /api/v1/licenses/activate`
Body: `license_key` (required), `device_id` (required, ≤191 chars), `device_name` (optional), `os` (optional), `product` (optional, not enforced by the controller — activation validates the key only).

→ `200 {valid:true, activated:true, message}` on success (including re-activating the same active device).
→ `422 {valid:false, activated:false, reason, message}` when the license is invalid or `reason: activation_limit` (active devices already at `max_activations`).
The request IP is stored on the activation.

### `POST /api/v1/licenses/deactivate`
Body: `license_key` (required), `device_id` (required).
→ `200 {valid:true, deactivated:true}` or `422 {valid:false, deactivated:false, reason}` (`not_found`, `not_activated`).

### `GET /api/v1/products/{slug}/latest-version?license_key=...`
Query: `license_key` (required).
- 404 if product unknown; 403 if the license is invalid for this product; 404 if no non-deprecated version exists;
- 200 `{ok:true, product, version, channel, released_at, release_notes, system_requirements, file_size}` for the newest release (`is_latest` first, then `released_at`). File download URLs are intentionally not returned by the API in v1; customers download through the authenticated portal.

## Error format

- Validation errors: HTTP 422 with Laravel's `{message, errors}` JSON (requests with `Accept: application/json`).
- Auth errors: HTTP 401 `{ok:false, message}`.
- Unknown routes under `/api/*` render JSON when `Accept: application/json` is sent (the exception handler renders JSON for `api/*`).

## Versioning

- Routes are prefixed `/v1`. Breaking changes should be introduced under `/v2` while keeping `/v1` for existing installs.
- Existing `api_tokens.abilities` allows scoping future endpoints (e.g. `licenses:validate`).
