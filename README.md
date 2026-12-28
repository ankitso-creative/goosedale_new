# Goosedale

Laravel 13 with Blade, Tailwind CSS 4, Vite, separate admin authentication and secure media storage. The admin migration uses the isolated goosedale_laravel database, preserving existing Laravel administrator data. Legacy functionality/schema are based on E:\xampp\htdocs\well-known and the confirmed goosedale_event (2).sql export; no legacy business records were imported. See docs/MIGRATION_TRACKER.md and docs/TESTING_REPORT.md for implemented modules, verification and remaining acceptance work. No live deployment or hosting cron registration has occurred.

## Installed versions

| Tool | Version |
| --- | --- |
| PHP (project-local CLI) | 8.5.14 NTS x64 |
| Laravel framework | 13.49.0 |
| Composer | 2.11.4 |
| Node.js LTS | 26.15.1 |
| npm bundled with Node | 11.21.3 |
| Tailwind CSS / Vite adapter | 4.3.5 |
| Vite | 8.4.6 |
| Laravel Vite plugin | 3.2.2 |
| Local database server | MariaDB 10.11.19 via PDO MySQL |

The project-local tool archives were downloaded from official sources and SHA256-verified. They are ignored under `.tools/`, which must never be deployed. XAMPP Apache and the persistent user PATH now select PHP 8.5.14 from E:\xampp\php-8.5.14. Composer is installed alongside it. Open a new terminal to pick up the updated PATH. The original PHP installation is retained for rollback. PHP is constrained to `~8.5.13`; Node 26 and npm 11 engines are enforced. Dependencies are locked in composer.lock/package-lock.json. Do not bypass platform or peer dependency checks.

## Start locally on this machine

Start XAMPP's database service, then from this directory:

```powershell
.\scripts\dev.ps1 serve
```

Open **http://127.0.0.1:8000**. It serves only public/. The root Apache `.htaccess` denies access to the project directory. Do not browse the project root through `/goosedale_new` or use PHP's server with the project root as document root. The helper does not change machine-wide PATH.

The local environment uses a dedicated `goosedale_event_app` database user and a separate testing user, each scoped to its own database with a generated private password. Existing XAMPP root credentials were left unchanged.

Compiled assets are already present. For frontend changes open a second terminal:

```powershell
.\scripts\dev.ps1 assets
# Or build the production files:
.\scripts\dev.ps1 build
```

Create your first account privately; no default credentials or registration endpoint exist:

```powershell
.\scripts\dev.ps1 artisan app:create-user
```

Sign in at `/login`. `/media` lists your uploads. Uploads default to private; choosing public makes the file available to anyone with its public link. Account passwords are entered interactively and hashed. Registration, password recovery and application-specific business workflows are outside this initial foundation.

For local scheduler work use a separate terminal:

```powershell
.\scripts\dev.ps1 schedule
```

This runs `php artisan schedule:work`; it is intentionally not installed as a permanent Windows service. See [CRON_SETUP.md](CRON_SETUP.md) for local checks, production cron and queue probes. Database queues are ready; the automatic worker is disabled until asynchronous business work is needed.

## Install on another development machine

Install PHP 8.5.13 or a newer stable 8.5 patch (latest security patch recommended), compatible stable Composer 2, Node 26 LTS and its bundled npm 11. Check PHP extensions and versions before installing dependencies. Use the official sources below; the local `.tools/` directory is not in source control. On a new Windows setup, official ZIP distributions can be extracted privately, verified against official checksums and selected on the terminal PATH. `scripts/dev.ps1` expects PHP and Node in `.tools/php` and `.tools/node`, plus `.tools/composer.phar`; otherwise use the commands directly with your verified tools.

Required runtime extensions: Ctype, cURL, DOM, Fileinfo, Filter, Hash, Iconv, JSON, Mbstring, OpenSSL, PCRE, PDO, PDO MySQL, Session, Tokenizer, XML, XMLWriter. ZIP helps Composer, Intl is installed locally, OPcache is recommended. Linux PCNTL supports individual queue timeouts; the bounded worker also has a parent process limit for Windows. No Docker or Redis is required.

Create separate application and testing databases with utf8mb4 and a dedicated user. Example SQL for NEW databases only (replace credentials privately):

```sql
CREATE DATABASE goosedale_event CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE goosedale_event_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'goosedale'@'localhost' IDENTIFIED BY 'REPLACE_WITH_A_PRIVATE_STRONG_PASSWORD';
GRANT ALL PRIVILEGES ON goosedale_event.* TO 'goosedale'@'localhost';
-- Provision a separate test account limited to goosedale_event_testing.*.
```

Do not recreate an existing database. Inspect its tables and take backups before migrations. Local MariaDB is compatible with Laravel's MySQL connection; the actual future hosting database must be checked independently. SQLite is not used for application or integration tests.

```sh
composer install --prefer-dist --no-interaction
# Copy .env.example to .env using your shell, then set actual database credentials.
# Generate a key ONLY when APP_KEY is empty on a new environment:
php artisan key:generate
php artisan migrate:status
php artisan migrate --pretend
php artisan migrate
npm ci
npm run build
php scripts/preflight.php
php artisan serve --host=127.0.0.1 --port=8000
```

There is no automatic `composer setup` script that rotates your key or migrates an unreviewed database. Preserve APP_KEY on all later updates. Do not run migrate:fresh or destructive reset commands.

## Tests and verification

Copy `.env.testing.example` to `.env.testing`, set its isolated database credentials and a testing APP_KEY, then run:

```sh
php artisan config:clear
php artisan migrate --env=testing
php artisan test
composer validate --strict
composer check-platform-reqs
composer audit
npm audit
npm run build
php scripts/preflight.php
```

On this machine use `scripts/dev.ps1 test`, `scripts/dev.ps1 composer audit`, etc. Tests use transactions on `goosedale_event_testing`; the base TestCase rejects another database or a cached configuration before database test traits execute. No test resets the application database. Test upload files use fake disks under storage/framework/testing, not application media. Do not run tests against production or export production credentials to the test environment. The database environment variables in phpunit.xml force the isolated database and clear DB_URL.

The suite covers authentication, CSRF, rate limiting, cookie/header security, private/public storage, MIME/extension/size rejection, owner checks even with signed links, expired/tampered links, traversal, metadata mass assignment, scoped listings, database charset/FKs, heartbeat staleness, database queue execution and duplicate worker protection. Initial verification passed 24 tests with 106 assertions, dependency audits, asset compilation, production caching and local HTTP checks. Hosting-specific verification remains part of the deployment checklist.

## Project structure

- app/Http/Controllers, Requests, Middleware: HTTP behavior, upload rules and response headers.
- app/Models/Media.php and app/Policies/MediaPolicy.php: file metadata and ownership checks.
- app/Services/MediaStorage.php: validated generated storage keys and streamed downloads through filesystem disks.
- app/Console/Commands and app/Jobs: safe operational checks, account provisioning and bounded queue worker.
- resources/views/components, partials, auth, media: reusable Blade templates. Vanilla JavaScript entry is available; no frontend framework or CDN dependency.
- routes/console.php: central, non-destructive schedule.
- database/migrations: users/sessions, database cache/locks, jobs/failed jobs and media metadata with indexes/FK.
- deployment/: secure split-public_html front controller example.
- scripts/: local tool wrapper and CLI-only hosting preflight.

Private uploads are in storage/app/private/media; deliberately public uploads are in storage/app/public/media. Only metadata/relative paths are stored in MySQL. Public-file fallback routes work without a symlink. Never link private media. Download responses are streamed attachments; an inline video player and HTTP range delivery are not included.

## Environment reference

All names below are configuration inputs; use `.env.example` locally and `.env.production.example` on hosting. Never commit secrets.

| Variables | Meaning / default |
| --- | --- |
| APP_NAME, APP_ENV, APP_DEBUG, APP_URL | Name, environment, debug toggle, canonical URL. Production must be production/false/HTTPS. |
| APP_KEY | Required environment-specific encryption key. Generate only once and preserve/back up privately. |
| APP_LOCALE, APP_FALLBACK_LOCALE, APP_FAKER_LOCALE | UI/fallback and test data locale; en/en/en_GB locally. |
| APP_MAINTENANCE_DRIVER | file; no Redis required. |
| APP_PUBLIC_PATH | Optional absolute HOSTING public_html path only for split layout; omit for standard public/ layout. |
| DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD | mysql connection, provider host, port and dedicated credentials. Local database is goosedale_event. |
| DB_CHARSET, DB_COLLATION | utf8mb4 / utf8mb4_unicode_ci for MariaDB/MySQL portability. |
| DB_SOCKET, DB_URL, MYSQL_ATTR_SSL_CA | Optional provider socket/connection URL/DB TLS CA. DB_URL can override individual settings: leave unset unless deliberately required. |
| SESSION_DRIVER, SESSION_LIFETIME, SESSION_ENCRYPT | database, 120 minutes, true. |
| SESSION_SECURE_COOKIE, SESSION_HTTP_ONLY, SESSION_SAME_SITE | false locally over HTTP; true/true/lax in HTTPS production. |
| SESSION_DOMAIN, SESSION_PATH, SESSION_COOKIE | Optional overrides; prefer Laravel's host-only cookie and / path defaults. |
| CACHE_STORE | database; shared lock storage for scheduler/worker. |
| QUEUE_CONNECTION, DB_QUEUE_RETRY_AFTER | database / 120 seconds. |
| QUEUE_SCHEDULE_ENABLED | false until asynchronous jobs and host support justify enabling the bounded scheduler worker. |
| DB_QUEUE_CONNECTION, DB_QUEUE_TABLE, DB_QUEUE, QUEUE_FAILED_DRIVER | Optional queue overrides; defaults use application DB, jobs, default queue, database-uuids failed jobs. |
| FILESYSTEM_DISK | local; general storage is private with automatic serving disabled. |
| MEDIA_PRIVATE_DISK, MEDIA_PUBLIC_DISK | private_media / public. Changing disks does not migrate existing files; review metadata/object migration first. |
| MEDIA_MAX_KB | 20480 KiB cap; PHP/web-server limits must also allow the request. |
| SCHEDULER_STALE_MINUTES | 5; heartbeat age threshold. |
| SECURITY_HSTS | false locally; true only after production HTTPS is working. |
| LOG_CHANNEL, LOG_LEVEL, LOG_DAILY_DAYS | daily / info locally, warning in production / 14 retained log files. |
| BCRYPT_ROUNDS | 12; tests use 4 only in the isolated environment. |
| BROADCAST_CONNECTION | log; no broadcast service needed. |
| MAIL_MAILER, MAIL_FROM_ADDRESS, MAIL_FROM_NAME | log for local development; smtp and a verified sender in production. |
| MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_SCHEME | Required for production SMTP as specified by provider; no mail service has been connected/tested. |
| VITE_APP_NAME | Optional public UI build variable. All VITE_ values are public: never put secrets there. |
| AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, AWS_DEFAULT_REGION, AWS_BUCKET, AWS_URL, AWS_ENDPOINT, AWS_USE_PATH_STYLE_ENDPOINT | Optional future S3 adapter settings; not required or configured now. |

Laravel's standard config files expose additional optional backend-specific settings; unused Redis, SQS and other connection examples do not create service dependencies. Only enable a backend after reviewing/installing its driver and deployment requirements.

## Deployment and operations

## Admin portal

Open **http://127.0.0.1:8000/admin** with the local development server running. `/admin/dashboard` is protected by a separate session guard and a server-side administrator privilege check. Customer logins do not grant admin access. Existing users default to non-admin; no accounts were automatically promoted.

Create an administrator interactively:

```powershell
.\scripts\dev.ps1 artisan app:create-admin
```

Enter a unique email and a confirmed strong password when prompted. The command rejects existing emails and never silently promotes or overwrites an existing customer. Passwords are hidden during entry and hashed by Laravel. No real administrator credentials were invented during setup.

The admin UI uses the official unmodified white logo, self-hosted Baskervville/Montserrat fonts, the supplied premium palette, and separate Vite entries (`resources/css/admin.css`, `resources/js/admin.js`). Its reusable templates live in `resources/views/admin/`; controllers and validation live under their respective `Admin/` directories. Routes are in `routes/admin.php`, authorization middleware in `AuthenticateAdmin.php`, and privilege schema in the additive `add_is_admin_to_users_table` migration. Tests cover guard isolation, session rotation, authorization, rate limiting, logout, CSRF, escaping and secure account creation.

The old portal's authenticated layout could not be inspected: its supplied admin URL returned an empty response with a redirect to the public site. Screenshots or authorized access are still needed to compare its internal navigation. No booking modules, dummy statistics or charts were added.

Verification after admin completion: **35 tests passed, 179 assertions**; production assets and configuration/route/view caching passed. Mobile login rendering was checked in headless Chrome. Interactive mobile sidebar testing across devices remains a manual acceptance check.

Read [DEPLOYMENT.md](DEPLOYMENT.md) for SSH/no-SSH steps, runtime selection, both public-root layouts, uploads, backups, rollback and the repeatable update checklist. [CRON_SETUP.md](CRON_SETUP.md) covers the single cPanel cron and opt-in database worker. [SECURITY.md](SECURITY.md) records the access model and remaining operational responsibilities. No code in this setup deploys itself to live hosting.

Official references used: [Laravel 13 installation](https://laravel.com/docs/13.x/installation), [deployment](https://laravel.com/docs/13.x/deployment), [scheduling](https://laravel.com/docs/13.x/scheduling), [queues](https://laravel.com/docs/13.x/queues), [filesystem](https://laravel.com/docs/13.x/filesystem), [PHP 8.5.14](https://www.php.net/releases/8_5_14.php), [Composer](https://getcomposer.org/download/), [Node releases](https://nodejs.org/en/about/previous-releases), [Vite](https://vite.dev/guide/), [Tailwind](https://tailwindcss.com/docs/installation/using-vite).
#   g o o s e d a l e _ n e w  
 


