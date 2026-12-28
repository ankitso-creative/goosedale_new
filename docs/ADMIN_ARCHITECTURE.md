# Laravel admin architecture

> Source: E:\xampp\htdocs\well-known. Modules: application\modules. Authoritative SQL: C:\Users\pc\Downloads\goosedale_event (2).sql. Laravel target: E:\xampp\htdocs\goosedale_new, database goosedale_laravel. No legacy records imported.

Module requests follow routes/admin.php -> AuthenticateAdmin -> module Form Request -> module Controller -> dedicated Service -> dedicated Repository -> Eloquent Model. Controllers orchestrate HTTP responses. Requests validate allowlisted fields and require the independent admin guard with is_admin. Services coordinate transactions, money/capacity rules, storage and jobs; repositories own database access. No arbitrary-table CRUD endpoint or source CodeIgniter runtime is embedded.

Controllers/requests live under app/Http/Controllers/Admin and app/Http/Requests/Admin. Services/repositories are under app/Services/Admin and app/Repositories/Admin. Blade modules and reusable components are under resources/views/admin; dedicated CSS/JavaScript use the existing admin Vite entries. The existing Goosedale palette, Montserrat/Baskervville fonts, logo/layout and responsive sidebar are reused. Public authentication remains separate.

LegacyCustomer uses tbl_users with hashed passwords and its own native password broker/token table. Administrator users remain in Laravel users, and the safe AdminSeeder does not overwrite an existing account. Profile changes are scoped to the authenticated admin and require current-password confirmation for sensitive changes.

DocumentService confines local font/cache access, disables PHP/JavaScript/remote fetching, renders trusted Blade templates with escaped data and stores generated PDFs under UUID keys on private_media. TicketService owns SVG QR generation and preserves the original name/ticket-count payload. Food/drinks services generate their own branded PDFs. Download controllers use authorized Form Requests and record IDs, never caller-supplied paths. No public symlink or external binary/service is required for these documents.

BookingEmailService builds confirmation/reminder/drinks messages; SendBookingEmail queues delivery on the existing database queue with bounded retries and duplicate-job protection. PDF attachments come only from validated private document keys. Logs and confirmation flags update after successful mail delivery. Saves queue confirmations after transaction commit. Tests use mail/queue fakes; local verification does not send real messages.

SettingsRepository applies configured result_per_page across module lists, with a safe bounded fallback. Legacy event timezone is independently configurable through LEGACY_TIMEZONE, avoiding an unrelated change to global application time.

The inspected source has no authoritative granular role matrix: its admin check only validates the admin session. Existing boolean admin authorization is preserved across modules. No guessed roles or insecure defaults are seeded. Payment interfaces and disabled refund integration are described in PAYMENT_INTEGRATION.md.

The existing scheduler heartbeat and optional bounded shared-hosting queue worker are preserved. Source Cron reminder methods begin with die(), and the Christmas email utility exits before delivery, so disabled bulk mail jobs were not enabled as scheduled tasks.

The follow-up review removed repository access through public service properties in order/food/drinks controllers. Repositories are private dependencies and list/form/retrieval data passes through dedicated service methods. Availability has its own authorized Form Request and optional validated edit-booking ID. Event edits lock the event row before checking existing allocations.

ContentPreviewService creates a sanitized text-formatting document for page/template previews without changing stored HTML. The frame has an empty sandbox and a restrictive CSP; scripts, external URLs, active forms and unapproved attributes are omitted. The original source remains escaped in a separate details view.

LegacyPreflightCommand delegates read-only SQL definition parsing to LegacyPreflightService and target introspection to LegacyPreflightRepository. SQL INSERT/DELETE/DROP statements from the source file are never sent to the database, and no import write mode exists.
