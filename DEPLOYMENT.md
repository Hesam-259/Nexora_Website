# Deployment Guide — Nexora on standard PHP/MySQL hosting

Nexora targets shared/VPS hosting with **PHP 8.2+**, **MySQL 8 or MariaDB 10.6+**, and a web server (Apache/LiteSpeed with `public/` as the document root). No Node.js, Redis or long-running worker is needed in production.

## 1. Build assets on your machine

The compiled CSS/JS are committed under `public/build` (or upload the folder after building):

```bash
npm ci
npm run build
```

Upload the project **without** `node_modules/`, `.env`, `tests/`, `storage/logs/*`, `storage/framework/cache/*`, `storage/framework/sessions/*`, `storage/framework/views/*`, and `database/*.sqlite`.

## 2. Create the database

In cPanel/DirectAdmin create a MySQL database and user, and grant all privileges to that user. Note the database name, user name, password and host (often `localhost`).

## 3. Configure `.env`

Copy `.env.production.example` to `.env` and fill in (`.env.example` is the local HTTP development template and must not be used as-is in production):

| Variable | Value |
| --- | --- |
| `APP_NAME` | `Nexora` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Output of `php artisan key:generate --show` (run locally or on server) |
| `APP_URL` | `https://your-domain.com` |
| `APP_TIMEZONE` | `Asia/Tehran` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` / `DB_PORT` | Usually `localhost` / `3306` |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | Your MySQL credentials |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` (set in `.env.production.example`; keep `true` behind HTTPS. Only `.env.example` local template uses `false`) |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` (optional; nothing requires a running worker) |
| `MAIL_MAILER` | `log` by default; set SMTP values when you have them |
| `PAYMENT_ONLINE_ENABLED` | `false` until you are ready |
| `ZARINPAL_MERCHANT_ID` / `ZARINPAL_SANDBOX` | Set only when enabling Zarinpal |
| `PAYMENT_GATEWAY_ATTEMPT_MINUTES` | Minutes an unpaid gateway attempt is reused instead of creating another pending payment (default `15`) |
| `PAYMENT_SETTLEMENT_TIMEOUT_HOURS` | Hours before an unsettled verified gateway payment is escalated for manual review (default `24`) |
| `TWO_FACTOR_CHALLENGE_SECONDS` | Lifetime of a pending administrator 2FA login challenge in seconds (default `300`) |
| `NEXORA_REQUIRE_ADMIN_2FA` | `false` by default; set `true` after all administrators enroll TOTP to enforce 2FA on admin routes |
| `SMS_ENABLED` | `false` |
| `RELEASES_DISK` | `local` (private storage) |
| `RELEASE_ALLOWED_EXTENSIONS` | `zip,exe,msi,apk,dmg,deb,rpm` (remove formats you do not distribute) |
| `INVENTORY_RESERVATION_HOURS` | Hours an unpaid order reserves physical stock (default `48`) |
| `SHIPPING_FLAT_RATE` | Flat shipping cost in Toman. Leave empty for manual quote. |
| `SHIPPING_FREE_ENABLED` | `false` by default; set `true` only if shipping is explicitly free |
| `TRUSTED_PROXIES` | Comma-separated proxy IPs/CIDRs behind a reverse proxy/CDN. Leave empty otherwise. Never `*`. |

Do **not** set `ASSET_URL` on normal hosting (leave it empty) so asset URLs follow your domain. `ASSET_URL=/` is only a workaround for tunnel/preview proxies and is already set in the local `.env` of the development VM.

Generate a key if needed:

```bash
php artisan key:generate --force
```

## 4. Upload files and set permissions

- Point the domain (or subdomain) document root to the project's `public/` folder. If your host does not allow changing the document root, put the app one level above `public_html` and copy `public/` contents to `public_html` (or use a rewrite to `public/index.php`); never expose `.env`, `storage/` or `database/` directly.
- Writable directories for PHP:

```bash
storage/            (recursive)
bootstrap/cache/    (recursive)
database/           (only if you keep SQLite locally; not needed on MySQL)
```

Typical permissions: directories `775`, files `664` (or `755`/`644` depending on host).

## 5. Install PHP dependencies

Upload `vendor/` from your machine (built with `composer install --no-dev --optimize-autoloader`) **or** run on the server if Composer and SSH are available:

```bash
composer install --no-dev --optimize-autoloader --no-interaction
```

`composer.lock` pins all versions.

## 6. Link storage and migrate

```bash
php artisan storage:link
php artisan migrate --seed --force
```

`--seed` loads editable placeholder content and the RBAC roles/permissions. It is safe to run once; later deployments only need `php artisan migrate --force`.

Create the first administrator (the command prints a generated password once, or pass `--password=`):

```bash
php artisan nexora:admin admin@your-domain.com --name="مدیر Nexora"
```

## 7. Optimise for production

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

After changing `.env` or config, run `php artisan optimize:clear` and re-cache.

## 8. Scheduler (cron)

The app schedules a daily backup and model pruning. Add one cron job in cPanel:

```
* * * * * cd /home/USER/nexora && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

Ask your host for the PHP CLI path (`which php` via SSH, or "PHP CLI" in cPanel). If cron is not available, skip it and back up manually (see [BACKUP-RESTORE.md](BACKUP-RESTORE.md)).

## 8.1 Production readiness check

After configuration and before opening the site, run:

```bash
php artisan nexora:doctor
```

It reports dangerous settings (debug mode, http URL, insecure cookies, missing key, wildcard proxies, online payments without credentials) without printing secret values. It exits non-zero on blocking `[ERROR]` items; fix all of them before go-live. Warnings (unencrypted sessions, log mailer, missing storage link, disabled 2FA enforcement) should be reviewed and documented.

## 8.2 Scheduled tasks

The scheduler runs `nexora:expire` every 15 minutes (first reconciles verified gateway payments awaiting settlement, then expires subscriptions/licenses, then releases expired stock and discount reservations for abandoned unpaid orders) and `nexora:backup --keep=14` daily. Keep the single cron entry from section 8; Laravel runs the sub-schedule.

After deploying or restoring an older database that may contain legacy plaintext license keys, run `php artisan nexora:encrypt-licenses --dry-run` and then `php artisan nexora:encrypt-licenses` (take a backup first).

Administrator two-factor authentication (TOTP) is available at `/admin/security` and is strongly recommended for every staff account. You can enforce it with `NEXORA_REQUIRE_ADMIN_2FA=true` after staff have enrolled.

### Upgrading from v0.2.1 to v0.2.2

1. Back up the database and `storage/` (`php artisan nexora:backup`).
2. Upload the new code (keep `.env` and `storage/`), then run `composer install --no-dev --optimize-autoloader` if `vendor/` is uploaded.
3. Run `php artisan migrate --force`. The new migration `2026_12_31_000002_final_integrity_hardening` adds `refunds.provider`, `refunds.payment_id`, `subscriptions.last_renewal_key`, `return_requests.restocked_at`, normalizes legacy `partially_refunded` order status values, scopes duplicate refund references by provider and adds unique indexes. It is additive and preserves historical records.
4. Clear and rebuild caches: `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache`.
5. Run `php artisan nexora:doctor` and smoke-test login, an order, and the admin dashboard.

## 9. HTTPS and headers

- Enable the free AutoSSL / Let's Encrypt certificate for the domain.
- Force HTTPS in `.htaccess` or the host panel.
- `.env.production.example` sets `SESSION_SECURE_COOKIE=true`; keep it `true` behind HTTPS and run `php artisan config:cache` after any change. Only use `false` temporarily for local HTTP testing.
- Security headers (CSP, X-Frame-Options, Referrer-Policy, etc.) are added by `App\Http\Middleware\SecurityHeaders`. The CSP uses a per-response nonce for all inline/Vite scripts and does not allow script `'unsafe-inline'`; `'unsafe-eval'` remains for the standard Alpine.js build.

## 10. Enabling payments and SMS (optional)

Nothing is enabled by default.

**Zarinpal (online payments):**

1. Set `PAYMENT_ONLINE_ENABLED=true`, `ZARINPAL_MERCHANT_ID=<merchant id>`, `ZARINPAL_SANDBOX=false` in `.env`.
2. Run `php artisan config:cache`.
3. Configure the callback URL in your Zarinpal panel: `https://your-domain.com/payments/callback/zarinpal` (the app sends `callback_url` in the request too).
4. Place a small test order and verify an amount on sandbox first. Orders become paid **only** after a successful server-side `verify` response and committed internal settlement. If settlement fails, the verified payment stays recoverable (`verified_pending_settlement`) and is retried by the callback or `nexora:expire`; cancelled orders with late verified payments are flagged for manual review/refund in the admin order payment history.

**SMS:** `SMS_ENABLED=false` by default and the only available driver is `log` (writes to the Laravel log). Add a real driver under `app/Services/Sms/` before enabling.

**Mail:** set `MAIL_MAILER=smtp` and the SMTP host/user/pass to send real email. With `log`, mails are written to `storage/logs/laravel-*.log`.

## 11. Stripe of the release process (summary)

1. Back up database + storage.
2. Upload new code (keep `.env` and `storage/`).
3. `composer install --no-dev --optimize-autoloader` (if vendor changed).
4. `php artisan migrate --force`.
5. `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache`.
6. Smoke-test: `/`, `/products`, `/admin`, login, place a test order.

## Troubleshooting

| Symptom | Likely cause / fix |
| --- | --- |
| 500 with blank page | Set `APP_DEBUG=true` temporarily and check `storage/logs/laravel-*.log`; usually permissions on `storage/` or `bootstrap/cache/`, or missing `APP_KEY`. |
| CSS/JS missing, page unstyled | `public/build` not uploaded, or `APP_URL`/`ASSET_URL` wrong. Run `npm run build` and `php artisan optimize:clear`. |
| Images not loading after upload | `php artisan storage:link` was not run, or `public/storage` is a copy rather than a symlink (host must allow symlinks; otherwise copy `storage/app/public` to `public/storage` and re-copy after uploads). |
| "No application encryption key" | Run `php artisan key:generate --force`. |
| Login loops back to /login | Cookies not saved: check `SESSION_SECURE_COOKIE` matches HTTPS, `APP_URL` scheme, and session table migrated. |
| 419 Page Expired | Stale session/cookie after deploy: clear browser cookies, ensure `SESSION_DRIVER=database` and `sessions` table exists. |
| 403 from admin | The user has no role with `admin.access`; use `php artisan nexora:admin email --role=administrator` or assign a role in Admin → Users. |
| `mysqldump` not found in backup | Shared hosts often disable `exec`. Use cPanel's database backup (see BACKUP-RESTORE.md). |
| `zip` extension missing | Install PHP `zip` extension or use host backup tools; the backup command will report an error. |

## Development VM notes

Inside this workspace PHP is static at `~/.local/php/php` (no system PHP/MySQL). Use `export PATH="$HOME/.local/php:$PATH"` before `php` / `composer` commands. Local database is SQLite (`database/database.sqlite`). The preview server runs on port 3000:

```bash
php artisan serve --host=0.0.0.0 --port=3000
```
