# RigVault

RigVault is a Laravel web app for keeping track of mining machines and their saved pool settings. [Live app](https://rigvault.zylonode.com/)

## Features

- **Accounts.** Register, sign in, and manage your profile. Optional authenticator-app two-factor authentication uses TOTP and one-time recovery codes.
- **Miner inventory.** Save each miner’s name, IP address, Stratum pool URL, and worker name. Each account can view only its own miners.
- **Pool changes.** Updating a saved pool URL requires ownership and confirmed 2FA. RigVault accepts `stratum+tcp://` and `stratum+ssl://` URLs and limits changes to five attempts per minute per user. Updates are saved in RigVault. Operators apply the saved settings to the physical miner separately.
- **Audit history.** Each successful pool change records who made it, the UTC timestamp, the request IP, and the old and new URLs. The miner update and audit row are saved in one database transaction.
- **Profile pictures.** Upload, replace, or remove a JPEG or PNG up to 4 MB and 2,048 × 2,048 pixels. RigVault decodes the upload, creates a new JPEG no larger than 512 × 512, and stores it outside the public web root. Profile pictures are served through an authenticated route.
- **Interface.** Blade views provide a public landing page with a sample fleet, menus for signed-in and signed-out visitors, and breadcrumbs for the workspace.

## Tools

| Area | Tools used |
| --- | --- |
| Application | Laravel 13, PHP, Composer |
| Interface | Blade and CSS served from `public/` |
| Authentication | Laravel Fortify for registration, sessions, TOTP, and recovery codes |
| Miner management | Eloquent, Laravel policies, validation rules, rate limiting, and database transactions |
| Avatar processing | PHP GD and Laravel Filesystem |
| Database | MySQL in production, SQLite for the local setup and in-memory feature tests |
| Testing | PHPUnit, Laravel HTTP tests, and fake filesystem storage |
| Production hosting | Ubuntu, CloudPanel, Nginx, PHP 8.5-FPM, and HTTPS |

## Local setup

Use PHP 8.5 to match production, Composer, and the PHP extensions required by Laravel, including `gd` and `pdo_sqlite` for the setup below.

```sh
git clone https://github.com/petegitspace/rigvault.git
cd rigvault
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

Open `http://localhost:8000`. The app pages use CSS checked into `public/`, so this setup can run without a frontend build.

## Tests

```sh
php artisan test
```

The feature tests use an isolated in-memory SQLite database. They cover account and TOTP flows, cross-account miner access, Stratum URL validation, rate limiting, audit consistency, fake image rejection, and JPEG re-encoding.

## Production

Set the web root to the application’s `public/` directory. Use MySQL with `pdo_mysql`, set `APP_ENV=production` and `APP_DEBUG=false`, and configure `APP_URL` for the HTTPS domain. Give the PHP process write access to `storage/` and `bootstrap/cache/`.

```sh
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

Use `/up` for a health check. Keep the production `.env` private and preserve its `APP_KEY` across deployments because it protects stored 2FA secrets. Include the MySQL database and `storage/app/avatars` in backups, and store the application key separately in a secrets vault.
