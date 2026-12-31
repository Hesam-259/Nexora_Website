# Backup and Restore — reliability notes (v0.2.1)

`php artisan nexora:backup` now refuses to report success unless a non-empty database backup is inside the archive:

- Requires PHP `ZipArchive`; fails with an error if missing.
- SQLite: fails if the configured database file is missing or empty.
- MySQL: requires `proc_open()` and a `mysqldump` binary; the database password is passed through `MYSQL_PWD` in the process environment, not as a command-line argument.
- Validates the dump file and re-opens the finished ZIP to confirm the database entry exists and has size > 0.
- Cleans temporary files and deletes partial archives on failure; returns a non-zero exit code.
- Rotates old archives only after a verified success; backups live under `storage/app/backups` (git-ignored, outside the public web root), use unique timestamp+random filenames and are created with mode `0640`.

If your shared host disables `proc_open()` or has no `mysqldump`, the command fails with a clear message. Use your hosting panel's database export and download `storage/app/public`, `storage/app/private` manually. Off-site backups remain the host/operator responsibility; no cloud provider is configured by default.

---

# Backup and Restore — Nexora

## What must be backed up

1. **Database** (MySQL on production): all tables. This holds orders, users, licenses, tickets, pages/sections, settings.
2. **Storage files:**
   - `storage/app/public/` — media library, product images, CMS section images, avatars, OG images (reachable via the `public/storage` link).
   - `storage/app/private/` — software release files (downloads), private attachments.
3. **`.env`** (kept separately and securely — contains `APP_KEY` and credentials; without `APP_KEY`, encrypted data and sessions cannot be decrypted).

Code can be redeployed from the repository/build; uploads and database cannot be recreated.

## Automated backup command

```bash
php artisan nexora:backup --keep=14
```

What it does:

- Creates `storage/app/backups/nexora-backup-YYYYMMDD-HHMMSS-xxxx.zip` with mode `0640` and prints its SHA-256.
- MySQL: runs `mysqldump --single-transaction --routines --triggers` with the password passed via `MYSQL_PWD` and adds `database.sql` to the archive.
- SQLite (local development): adds `database.sqlite` to the archive.
- Adds all files from `storage/app/public` and `storage/app/private`.
- Re-opens the archive to verify the database entry is non-empty; deletes partial archives on failure and returns non-zero.
- Deletes old archives beyond `--keep` (default 14) only after a verified success.
- If `mysqldump` is unavailable or `proc_open()` is disabled, the command fails cleanly — use the hosting panel's database backup in that case.

The command is scheduled daily at 03:00 in `routes/console.php` when the Laravel scheduler cron is configured:

```
* * * * * cd /home/USER/nexora && php artisan schedule:run >> /dev/null 2>&1
```

> Backups stored inside `storage/app/backups` are **not** in the git repository and are not web-accessible. Copy them off the server regularly (see below).

## Off-site copies (recommended)

- **cPanel / DirectAdmin:** use *Backup Wizard* or *Backup → Download a Full Account Backup* or *Backup MySQL Databases* regularly (host-side scheduled backups).
- Download the newest `storage/app/backups/*.zip` with SFTP at least weekly and keep copies on another machine/cloud drive.
- Keep `.env` in a password manager, not in the same archive as the database if the archive is stored somewhere shared.
- Before every deployment or upgrade, run `php artisan nexora:backup` and also take a database snapshot from the hosting panel.

## Restore procedure

### 1. Put the site in maintenance mode (optional but recommended)

```bash
php artisan down
```

### 2. Restore the database

**From a cPanel/phpMyAdmin SQL dump:**

1. Create an empty database and user (or reuse the existing ones).
2. Import the `.sql` file in phpMyAdmin (or `mysql -u user -p dbname < database.sql`).
3. If the database name/user differ from the old ones, update `DB_*` in `.env`.

**From a `nexora:backup` archive:**

1. Extract `database.sql` (or `database.sqlite` for SQLite local restore) from the zip.
2. Import it with phpMyAdmin/`mysql` (or copy `database.sqlite` to `database/database.sqlite` locally).

### 3. Restore storage files

Extract the archive and copy:

- `app/public/*` → `storage/app/public/`
- `app/private/*` → `storage/app/private/`

Then ensure permissions (`775` directories / `664` files) and re-create the storage link if needed:

```bash
php artisan storage:link
```

If the host does not support symlinks, copy the contents of `storage/app/public` into `public/storage` instead.

### 4. Restore `.env` if needed and clear caches

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 5. Verify

- Open `/` and `/products`.
- Log in as an admin and check `/admin/orders`, `/admin/licenses`, `/admin/media`.
- Check that a media image URL (`/storage/...`) loads and a licensed download from the customer portal works.
- Check `storage/logs/laravel-*.log` for errors, then bring the site back: `php artisan up`.

## Test restores periodically

At least once before launch and after major changes, restore a backup into a staging database/folder and verify the checks above. A backup that has never been restored is not proven.

## Notes

- License keys and payment records live in the database; restoring an older database will lose orders, licenses and tickets created after that backup. Coordinate with customers if necessary.
- Never commit backups, dumps, `.env` or uploaded private files to git (they are in `.gitignore`).
- In the v0.2.1 verification VM (2026-12-31), `mysqldump` was not available. The SQLite backup archived the database plus `storage/app/private` files with mode `640`; `database.sqlite` was extracted, restored into a fresh file and verified (`products=5`, `pages=8`, `settings=23`, `migrations=14`). The MySQL dump path still needs verification on a host with `mysqldump`.
- SQLite backups copy the configured database file directly. Run the backup during low activity or maintenance mode when using SQLite so the copied file is a consistent snapshot; on MySQL, `mysqldump --single-transaction` is used.
