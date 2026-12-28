# Shared hosting deployment

This is a deployment runbook, not a record of a live deployment. No hosting account has been connected. Confirm your provider's capabilities before uploading anything. Read [CRON_SETUP.md](CRON_SETUP.md) and [SECURITY.md](SECURITY.md).

## Hosting requirements

- PHP **8.5.13 or later within 8.5** for BOTH the website and CLI. The project constrains PHP to `~8.5.13` for local compatibility; use the latest supported 8.5 security patch in production. Never bypass Composer platform checks. Laravel is locked to the installed stable 13.x release in `composer.lock`.
- PHP extensions: Ctype, cURL, DOM, Fileinfo, Filter, Hash, Iconv, JSON, Mbstring, OpenSSL, PCRE, PDO, PDO MySQL, Session, Tokenizer, XML and XMLWriter. ZIP is useful for Composer installs; Intl is available locally. PCNTL enables individual queue job timeouts on Linux, but is unavailable on Windows. OPcache is recommended.
- Laravel supports MySQL 5.7+ and MariaDB 10.3+; use a vendor-supported server release, preferably MySQL 8 or MariaDB 10.11+. Confirm the actual hosting version with `SELECT VERSION()`. Local testing uses MariaDB 10.11.19 via PDO MySQL. Oracle MySQL has not been tested here.
- Apache 2.4 with rewrite support and the supplied public `.htaccess` rules permitted. If `Options` or headers directives are forbidden, have hosting support apply equivalent server configuration; never remove access restrictions as a quick fix.
- Cron at one-minute intervals, writable `storage/` and `bootstrap/cache/`, HTTPS, sufficient disk quota. Optional scheduled queue processing needs `proc_open` and child PHP execution; check disabled functions, PCNTL, CPU and runtime limits before enabling it.
- No production Node.js, Redis, Supervisor, Docker, Octane or permanent worker required.

## Preferred layout

```text
/home/CPANEL_USERNAME/
    laravel-app/             # application, vendor, .env, private storage
        public/              # the ONLY domain document root
```

In cPanel **Domains → Manage → Document Root**, select `/home/CPANEL_USERNAME/laravel-app/public` if your provider allows it. The primary domain may need a provider-assisted change. Do not put the entire application inside a reachable `public_html`. The root `.htaccess` denies accidental Apache access as defense in depth, not as a substitute for the correct layout. Only the public directory's `.htaccess` grants web access.

## Before each release

1. Review the diff and migrations. Use additive, backward-compatible migrations wherever possible. Obtain approval before any destructive data or file operation.
2. Test locally with the dedicated testing database, run `composer audit` and `npm audit`, then `npm ci` and `npm run build`. Commit both lockfiles. Never run `composer update` on production.
3. Prepare a clean staging directory outside the web root. Copy application code, `composer.json`, `composer.lock`, `artisan`, bootstrap/config/database/resources/routes/public and `scripts/preflight.php`. Include the built `public/build/` and dotfiles. Do not copy local `.env`, `.env.testing`, `.tools`, `.backups`, `.git`, tests, node_modules, `public/hot`, local sessions/logs/uploads, or generated bootstrap/cache PHP files.
4. In that staging directory run `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction` with the required PHP. Package `vendor/` for hosts without Composer. Do not switch the development workspace's vendor directory to no-dev merely to package a release. The runtime dependencies are PHP code; still verify platform requirements on the target server. Never ship a locally generated config cache: it contains local paths and secrets.
5. Make a consistent database backup and matching copies of `storage/app/private`, `storage/app/public`, production `.env` and any separate public uploads. Keep them encrypted outside the document root and off-host. Pause writes for consistency when needed. Record a rollback version and verify backup restoration on a separate database.

## Initial deployment with SSH or Terminal

For the admin portal release, include the new admin controllers/request/middleware/command, routes, templates, fonts/logo source assets and compiled `public/build/`. Run the additive `add_is_admin_to_users_table` migration through the normal reviewed migration process. Existing accounts remain non-admin. Provision the first administrator with `PHP artisan app:create-admin` interactively, then visit `https://YOUR_DOMAIN/admin`. On hosts without Terminal, request a secure interactive provisioning session from hosting support; do not expose an HTTP account-creation script or place passwords in cron arguments. Laravel Boost is development-only and omitted by production `composer install --no-dev`. The scheduler and cron command are unchanged.

1. Upload to `laravel-app/` outside the web root. Select PHP 8.5 in **MultiPHP Manager** or the provider's **Select PHP Version**, then verify the exact patch and extensions. CLI and web PHP can differ. Ask support for a PHP information report if needed; do not leave `phpinfo()` publicly accessible.
2. Create the database and a dedicated database user in **MySQL Database Wizard / Manage My Databases**. Assign privileges only to this database. Use cPanel's fully prefixed names in `.env`; do not use root or a blank password.
3. Copy `.env.production.example` to `.env` on the server. Set the real domain, database and SMTP values. Keep `APP_ENV=production`, `APP_DEBUG=false`, secure encrypted cookies and daily logs. Enable HSTS only after HTTPS works. Use a NEW key only for a brand-new environment: `PHP artisan key:generate`. Preserve the existing key on all later updates.
4. Run the following with `PHP` replaced by the verified absolute PHP CLI path:

```sh
cd /home/CPANEL_USERNAME/laravel-app
PHP composer.phar install --no-dev --prefer-dist --optimize-autoloader --no-interaction
PHP composer.phar check-platform-reqs --no-dev
PHP scripts/preflight.php
PHP artisan migrate:status
PHP artisan migrate --pretend --force
PHP artisan migrate --force
PHP artisan config:cache
PHP artisan route:cache
PHP artisan view:cache
PHP artisan schedule:list
```

Upload a verified Composer PHAR outside the public directory if `composer` is unavailable, or upload the prepared vendor directory and omit the install command. `preflight.php` checks runtime extensions, database connection, manifest, writable directories and core production settings; it does not replace a hosting review.

5. Set permissions by hosting ownership model: usually directories 755, files 644, `.env` 600 (or 640 only when needed for the PHP group). Allow only the application user/group to write `storage/` and `bootstrap/cache/`; some hosts require 775 for these directories. Never use 777. Backups require similarly restricted access.
6. Configure the single cron entry in [CRON_SETUP.md](CRON_SETUP.md). Run the queue probe and heartbeat checks. Enable the scheduler queue option only if asynchronous business jobs are added and the host supports it.
7. Create an account using `PHP artisan app:create-user`. The password is entered interactively, hashed, and not placed in shell history. Public registration and password recovery are not implemented. Confirm login, private upload, public upload and cross-account denial before launch.
8. Smoke-test the HTTPS site, CSS, sign-in, sessions, uploads and signed links. Confirm `/up` succeeds. Check server logs and that requests for `/.env`, `/.git/config`, `/composer.json`, `/vendor/autoload.php`, `/storage/logs/laravel.log` and private paths return 403/404, never content. Inspect the built assets and cookie/security headers.

## Without SSH / Terminal

1. Prepare the full release including production vendor dependencies and compiled assets locally as above. Upload/extract with cPanel File Manager with **Show Hidden Files** enabled. Do not extract private code under a public document root, even temporarily.
2. Create `.env` through File Manager using the production template. For an initial key, generate a separate production key in a secure local staging environment and transfer it privately; do not reuse a development key or paste it into tickets, URLs, logs or source control. Preserve the existing key for updates.
3. Use cPanel **Cron Jobs** for temporary CLI operations using the verified PHP path. For example, run `cd /home/CPANEL_USERNAME/laravel-app && /PATH/TO/PHP artisan migrate --force` once in a coordinated maintenance window after inspecting the migration SQL locally. Monitor cron email, then remove the temporary entry immediately after it succeeds. Schedule separate one-time entries for `scripts/preflight.php`, `config:cache`, `route:cache` and `view:cache`, or have hosting support execute the ordered commands. Do not schedule migrations as an ongoing recurring task.
4. If CLI Composer is unavailable, vendor must already be included. If CLI/cron is entirely unavailable, obtain provider assistance; no public web installer or cron URL is included.
5. Have the provider securely provision the first account if you cannot use the interactive command. Do not add a default password, exposed seeder or public registration workaround.
6. Keep only the permanent `schedule:run` cron entry after deployment and validate it. No live cron has been registered by this setup.

## Fixed public_html alternative

```text
/home/CPANEL_USERNAME/laravel-app/     # private application, vendor, .env, storage
/home/CPANEL_USERNAME/public_html/    # public contents ONLY: index.php, .htaccess, build
```

Copy only the contents of `laravel-app/public/` to `public_html/`, including `.htaccess` and `build/`. Use [deployment/public_html.index.php.example](deployment/public_html.index.php.example) as `public_html/index.php`; adjust the sibling application directory if necessary. In production `.env` set `APP_PUBLIC_PATH=/home/CPANEL_USERNAME/public_html` to align Vite, public_path helpers, storage links and Artisan commands. This path is hosting configuration, never hardcoded in core logic. Rebuild server config caches after setting it. Keep `.env`, vendor, backups, config, database, source and private storage outside `public_html`.

## Storage and symlinks

Private uploads use `storage/app/private/media/` and NEVER a public link. Public uploads use `storage/app/public/media/`. The default UI's `/public-media/{uuid}` route streams explicitly public files without a symlink, so unsupported symlinks are not a blocker. Private access still requires both a session and a signed owner-authorized link.

If you need direct public URLs, run `PHP artisan storage:link` only when supported, linking only `storage/app/public`. Include its `.htaccess` and verify script execution is denied within the linked directory. Never link `storage/app` or `storage/app/private`. An approved future public-disk root under `public_html` must enforce the same MIME, extension and execution restrictions; the streaming fallback avoids that extra configuration.

For S3 later, add the official Flysystem S3 adapter, configure separate private/public disks, keep objects private by default, and switch the two `MEDIA_*_DISK` settings. Metadata stores logical disk names and relative keys. Migrate existing object keys/metadata in a reviewed change; changing the setting alone does not move existing files. The storage service continues streaming through the same authorization layer; never publish private bucket objects.

## Repeatable update checklist

- [ ] Review migrations; test, audit and build a versioned release using the lockfiles.
- [ ] Back up the live database, matching media and `.env`; verify free disk space and restore procedure.
- [ ] Pause scheduler/queue work and let the bounded worker finish; enter maintenance with `PHP artisan down` when required.
- [ ] Upload code/vendor/built assets. Preserve production `.env`, APP_KEY, uploads, private storage and database records. Do not replace the whole `storage/` directory. Do not overwrite persistent files with local copies.
- [ ] Remove old server config/route caches with Artisan before changing configuration. Run preflight, migration preview and reviewed `migrate --force`. Never use `migrate:fresh`, `db:wipe`, database drops or automatic rollback on live data.
- [ ] Rebuild config/routes/views caches on the server. Use `PHP artisan up`, restore cron and run heartbeat/queue/site smoke checks. Requests and bounded workers use the new release on their next invocation.
- [ ] Retain the previous code release and backups privately for rollback. Preserve old hashed assets until no old pages reference them; do not run automatic asset/file cleanup without approval.

## Rollback and backup commands

Use the provider's backup facility, phpMyAdmin export, or `mysqldump --single-transaction --routines --triggers -u DATABASE_USER -p DATABASE_NAME > /PRIVATE/BACKUP/database.sql` (use `mariadb-dump` where appropriate). Pause writes when tables are not transactional or when coordinating media snapshots. Export credentials by prompt/protected client options, never command-line password arguments. Do not store SQL or zip backups in the web root. Test restoration into a NEW isolated database, not the live database.

If a release fails, enter maintenance, stop cron, restore the previous compatible code/vendor/assets, preserve `.env` and current media, rebuild caches, verify, then resume. Do not automatically run `migrate:rollback`: reverting schemas may destroy new data. Prefer a reviewed forward fix. A full database/media restoration needs explicit approval, a coordinated snapshot, and a plan for writes made since the backup.

## Troubleshooting

| Symptom | Checks |
| --- | --- |
| 500 | Private daily log; APP_KEY present; PHP version/extensions; vendor installed; writable storage/cache; `.htaccess` directives permitted. Never expose debug output. |
| 403 everywhere | Domain must point to public; root deny rule is intentional. Ensure the public override is allowed by Apache. |
| 404 except homepage | mod_rewrite, AllowOverride and public `.htaccess`; verify domain document root. |
| Vite manifest missing / plain page | Upload `public/build`, remove `public/hot`, set APP_PUBLIC_PATH for split layout, check APP_URL and HTTPS. |
| 419 / login loops | HTTPS URL, secure cookies, cookie domain/path, database sessions, consistent APP_KEY, clear stale config cache. |
| SQLSTATE / access denied | Prefixed database/user, assigned privileges, DB_HOST, pdo_mysql, actual database version. |
| Upload 413 / missing upload | Align provider request limit, PHP post_max_size > upload_max_filesize, app MEDIA_MAX_KB; default app cap 20 MiB. |
| Scheduler stale | Correct CLI PHP, cron frequency/timezone, private logs, permissions, config cache, maintenance mode. |
| Worker never runs | Enable only after host capability review; check proc_open, disabled functions, cron, jobs table, worker lock and failed_jobs. |
| Signed link 403 | Link expires after five minutes; reload file list. Keep scheme/host/proxy configuration consistent; do not remove signature/auth middleware. |

If behind a reverse proxy, configure only the provider's known trusted proxy addresses and forwarded HTTPS headers in Laravel middleware. Do not blindly trust arbitrary proxy headers. Ask the host to enforce HTTPS redirects and OPcache settings.

Official references: [Laravel 13 deployment](https://laravel.com/docs/13.x/deployment), [database](https://laravel.com/docs/13.x/database), [filesystem](https://laravel.com/docs/13.x/filesystem), [Vite](https://vite.dev/guide/), [Tailwind Vite integration](https://tailwindcss.com/docs/installation/using-vite).


## Migrated admin modules and private documents

Deploy the reviewed legacy schema, customer reset-token and lookup-index migrations with the module classes, routes, Blade views and rebuilt assets. The local target is goosedale_laravel; production must use a separate cPanel-prefixed target database. Preserve existing Laravel data, APP_KEY, .env and persistent storage. Installing this release does not authorize importing the legacy SQL dump.

Composer is resolved against PHP 8.5.13 and supports 8.5.14; check both web/CLI environments with composer check-platform-reqs. PDF/QR generation uses pure-PHP Dompdf and Endroid with DOM, SimpleXML and iconv. Keep storage/framework/cache writable for font metrics and temporary rendering, and storage/app/private/media private and writable for UUID document objects. Ship resources/fonts/admin with the application. SVG QR output does not require GD, a shell command or a paid API.

PDF downloads require an authenticated administrator; do not symlink private document storage to public_html. Exclude .tools, .backups, test output and SQL exports from the deployed web root. Confirmations and reminders use the existing database queue; enable the bounded worker only after configuring and testing SMTP. Source disabled bulk-email cron utilities were not enabled.

Payment/refund execution remains disabled. Configure future sandbox secrets only through .env placeholders and follow docs/PAYMENT_INTEGRATION.md before enabling a reviewed adapter. Production provider activation requires separate approval.
