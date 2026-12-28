# Security model and operational requirements

The website document root must be **public/**. Application code, `.env`, `.git`, vendor, configuration, database files, private media, logs and backups belong outside it. The root Apache deny rule is a fallback; a correct document root is mandatory. Do not use 777 or publish PHP information, migration, cache-reset or cron endpoints.

## Authentication, requests and data

Admin routes use a dedicated `admin` session guard, while the public site retains `web`. Administrator logins require `is_admin=true`, and middleware rechecks this privilege for every protected request, including JSON requests. The privilege flag is not mass assignable. Failed admin logins use a generic error and independent account/IP rate limits. Logout is POST/CSRF-protected, removes the admin guard login, invalidates the shared session and regenerates its CSRF token; invalidating the shared session also clears other logins stored in that session. Only the interactive `app:create-admin` command provisions new administrators. It rejects duplicate emails instead of promoting existing accounts.

- Session-based Laravel authentication; login has per-IP and per-account rate limits. Login regenerates the session ID; logout invalidates the session and rotates CSRF tokens. There are no default accounts, public registration or password recovery routes. Provision accounts interactively with `app:create-user`. The command requires a confirmed password of at least 12 characters with mixed case, numbers and symbols. User passwords use Laravel's hashed cast and bcrypt (production cost 12).
- Web routes retain Laravel's CSRF middleware; state-changing forms include `@csrf`. Passwords are never flashed as old input. Use only validated data, Eloquent/query bindings and escaped `{{ }}` Blade output. Never interpolate request values into SQL or use unescaped Blade output for user content.
- Metadata cannot be mass-assigned from a request. The storage service explicitly sets ownership, logical disk, server-generated path, detected MIME, size and visibility. File listings are owner-scoped and paginated. Foreign keys and unique/index constraints enforce relationships and query access paths.
- Production uses HTTPS, `APP_DEBUG=false`, encrypted database sessions, HttpOnly secure SameSite=Lax cookies, daily private logs with 14-file retention, nosniff, frame denial, referrer/permissions policies and a self-only CSP. HSTS is enabled only after valid HTTPS; it does not include subdomains by default. Development permits Vite HMR. The web server supplies key headers for static files as well.

## Private and public media

Private: `storage/app/private/media/` on `private_media`. Public: `storage/app/public/media/` on `public`. Private is selected by default; public visibility must be chosen explicitly. Do not create links to private storage. Automatic local-disk serving is disabled.

Private downloads require an authenticated session, an unexpired five-minute signed URL AND a policy match between the current user and owner. A signature is not authorization: forwarding a valid link does not grant another account access. Non-owners receive 404. UUIDs reduce guessability but the policy is the access control. The public fallback route checks `visibility=public` before serving anything.

Uploads allow JPEG, PNG, WebP, PDF, MP4 and WebM only, with a 20 MiB default limit. Both server-detected MIME and filename extension are validated, their pairing is checked, and executable extensions (including dangerous double extensions) are rejected. SVG, HTML, scripts, archives and office macro documents are not accepted. Client filenames/paths never become storage keys or download names: UUID filenames and canonical extensions are generated server-side. Ownership/visibility cannot select an arbitrary disk. Downloads additionally validate the stored disk/path shape, preventing path traversal even if metadata is corrupted.

Files stream through the filesystem adapter instead of being fully loaded into PHP memory. Controlled downloads use attachment disposition, `application/octet-stream`, nosniff, no-store and a restrictive sandbox CSP. PDFs and videos are downloads in this base; no inline viewer or range-streaming player has been added. Public files can be reached by anyone who knows their public URL. The optional symlink exposes only intentionally public files, with script execution blocked by Apache rules. Default public delivery needs no symlink.

MIME/extension validation is not antivirus scanning or proof a document is harmless. Before accepting untrusted Internet uploads at scale, assess antivirus/quarantine, quotas and moderation against the actual product needs. Never execute or server-side include an upload. Additional media types require reviewed validation and storage rules. The current allowlist and attachment delivery intentionally keep the accepted surface small.

## Secrets and logs

Never commit credentials, APP_KEY, `.env` variants, SQL exports, private media, vendor/config caches or deployment tokens. `.gitignore` excludes local tools, backups, env files, uploads, generated assets and runtime cache data. Only credential-free environment examples are tracked. Preserve APP_KEY permanently per environment and back it up securely; changing it can invalidate sessions and encrypted data. Do not copy local keys into production.

Laravel logs remain outside the public root. Application code logs operational outcomes without credentials or upload content. Framework errors, queue payloads/failed exceptions and SMTP log mail can contain user data: restrict log and database access, use real SMTP in production and apply your retention/privacy policy. Do not log request bodies, passwords, tokens, signed links or entire environment arrays. Exception traces are private, never a reason to turn on public production debugging.

The local XAMPP root account currently has no password; this existing machine-wide setting was not changed. Laravel now uses a dedicated `goosedale_event_app` account scoped to its database, and tests use a separate `goosedale_event_test` account scoped only to the testing database. Their random passwords are stored only in ignored local environment files. Restrict the existing root account and database network access before shared/multi-user development. Both project-local PHP and XAMPP Apache now run PHP 8.5.14. Apache and the persistent user PATH use the side-by-side E:\xampp\php-8.5.14 installation; the original PHP files and a complete rollback backup are retained outside the web root.

## Release review

Run `composer validate --strict`, `composer check-platform-reqs`, `composer audit`, `npm audit`, application tests and `scripts/preflight.php`. Build locally. Check sensitive paths over the actual hosting HTTP server after configuring its document root; automated Laravel tests do not prove a hosting server's Apache rules are applied. Review proxy, TLS, filesystem ownership and PHP settings on that host.

Back up database, matching media and APP_KEY/.env privately and test restoration in isolation. Preserve them on updates. Destructive cleanup, database resets, restoration over live records and deployment require explicit authorization. The only built-in scheduler work is a harmless heartbeat plus an opt-in bounded queue runner.

Security references: [Laravel authorization](https://laravel.com/docs/13.x/authorization), [filesystem](https://laravel.com/docs/13.x/filesystem), [CSRF](https://laravel.com/docs/13.x/csrf), [deployment](https://laravel.com/docs/13.x/deployment).

