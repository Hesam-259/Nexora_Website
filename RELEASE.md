# Release Guide — Nexora

This file explains the two release archives and how to build/publish them.

## Deliverables

| Archive | Contents | Purpose |
| --- | --- | --- |
| `nexora-source-<version>.zip` | Complete git-tracked source tree and documentation. No `vendor/`, `public/build/`, `node_modules/`, `.env`, uploads or database files. | Development, audit and rebuilding. |
| `nexora-production-<version>.zip` | Application code, `vendor/` installed with `composer install --no-dev`, compiled `public/build`, migrations/seeders, `.env.example`, deployment docs. No `.env`, secrets, `node_modules`, SQLite data, uploads, backups or private releases. | Upload to shared PHP/MySQL hosting. |
| `SHA256SUMS.txt` | SHA-256 checksums for both archives. | Download integrity check. |

## Automated release (GitHub Actions)

`.github/workflows/release.yml` runs on pushes to `main` (version read from the `VERSION` file, existing releases are not overwritten), on `v*` tags, or manually (`workflow_dispatch`, inputs: version and prerelease flag). It:

1. Builds the source archive from `git archive HEAD`.
2. Installs production Composer dependencies and builds Vite assets.
3. Builds the production archive and verifies required files and forbidden files.
4. Generates `SHA256SUMS.txt`.
5. Uploads all files to a GitHub Release using `GITHUB_TOKEN`.

Example manual run: version `v0.2.0-rc.2`, prerelease `true`.

Current published prerelease: [v0.2.0-rc.2](https://github.com/Hesam-259/Nexora_Website/releases/tag/v0.2.0-rc.2). (An earlier `v0.2.0-rc.1` prerelease was built before the final CI and migration-rollback fixes.)

## Local build for verification

```bash
scripts/build-release.sh v0.2.0-rc.2
```

## Production archive installation (summary)

1. Extract `nexora-production-<version>.zip` outside the web root.
2. Point the domain document root to `public/` (or copy `public/` to `public_html` if the host requires it).
3. Copy `.env.example` to `.env` and fill database/URL/key values.
4. Run `php artisan key:generate --force`, `php artisan migrate --force`, `php artisan nexora:admin ...`, `php artisan storage:link`.
5. Run `php artisan nexora:doctor` and `php artisan config:cache && php artisan route:cache && php artisan view:cache`.

See [DEPLOYMENT.md](DEPLOYMENT.md) for the complete beginner guide.

## Verification note

The production archive is checked structurally in CI (vendor autoload, compiled manifest, required files, no forbidden secrets/data). The production archive was also extracted locally, configured, and verified with `key:generate`, `migrate:fresh --seed`, `route:list` (241 routes) and `nexora:doctor`. Manual screenshot review across every admin page and viewport remains open in `TODO.md`.
