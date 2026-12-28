# Migration tracker

> Source: E:\xampp\htdocs\well-known. Modules: application\modules. Authoritative SQL: C:\Users\pc\Downloads\goosedale_event (2).sql. Laravel target: E:\xampp\htdocs\goosedale_new, database goosedale_laravel. No legacy records imported.

All 15 top-level module folders were inventoried. Thirteen active folders have Laravel implementations; food and drinks use separate resources. The two unrelated inactive modules and nested leads are excluded because their tables/constants are absent from the authoritative export and their navigation is inactive. Automated coverage establishes the listed behavior; authenticated acceptance testing against the old admin and approved real-data reconciliation remain separate checks.

| Source module | Laravel admin route | Implemented and tested scope | Remaining limitation |
| --- | --- | --- | --- |
| booking_places | /admin/booking-places | Event CRUD, filtering, table totals, sold AJAX, images/downloads, booking dependency guards | Source date/timezone retained; no original files copied |
| confirmation_email | /admin/confirmation-recipients | Recipient CRUD, status AJAX, pagination, filtered CSV | Source name/phone CSV columns have no backing SQL fields; remain empty |
| dashboard | /admin/dashboard | Real counts/totals and four-sheet financial XLSX; booking/drinks reconciliation test | Real-record reconciliation awaits a separately approved import |
| emails_logs | /admin/email-logs | Search/filter/view/delete, queued resend, delivery validation | Obsolete arbitrary-column change_status has no status column in SQL; excluded |
| manage_blog | Excluded | Reviewed inactive scaffolding | BLOGS_TABLE and related constants/tables absent; no invented module |
| manage_condition_report | Excluded | Reviewed inactive scaffolding | Condition/project/employee-related tables absent |
| manage_emails | /admin/email-templates | CRUD, slug preservation, recipient/timing fields, content editing, isolated formatted preview, booking/reminder consumers | SMTP delivery not exercised locally |
| manage_manu_choices | /admin/menu-choices | CRUD, category/event/status filters, pagination, status AJAX | No legacy records seeded |
| manage_media | /admin/gallery | Image CRUD/replacement, safe generated paths, authorized downloads | Existing legacy file copy awaits separate migration approval |
| manage_orders | /admin/orders | Customer/event-linked bookings; ticket/table capacity; locked allocation; manual amount overrides; calculated balances; edit/detail; successful/refunded/overdue/cancelled views; filters; legacy summaries; CSV/all/single exports; bank statuses; confirmation/reminder jobs; QR tickets/private PDFs | Refund execution intentionally disabled by user. Source delete is commented out. Source active toggle references absent column and is excluded |
| manage_users | /admin/customers | CRUD, filters/status, CSV, secure hashes, native expiring one-use reset links, linked-booking deletion protection | Customer table remains separate from administrator accounts; no MD5/plaintext password email |
| menu_submissions | /admin/food-submissions and /admin/drinks-orders | Booking linkage; food/guest/dietary choices; cheese charges/status; menu flags; food CRUD; drinks add/edit; catalogue/prices/quantities; totals/paid validation; private PDFs; CSV/all/single exports; queued drinks confirmations | Customer-facing Stripe checkout is not enabled. Invalid active toggle excluded; manual bulk menu flag repair is replaced by scoped service updates |
| pages | /admin/pages | CRUD/filter/show; source slug rules; description-only update behavior; isolated formatted preview | Only safe text-formatting elements are rendered; original HTML remains unchanged |
| profile | /admin/profile | Current admin profile/password, current-password confirmation, unique email, session regeneration | Nested leads has unresolved tables and no active navigation |
| settings | /admin/settings | Website/SEO/contact/footer/discounts/weekdays/logo; stored pagination applied across module lists | Unconfigured values remain empty; no fabricated production settings |

## Preserved and corrected rules

- Legacy dates use Asia/Kolkata, matching the running source code. Unix timestamps and original table/column names are retained.
- Orders retain cutoff 1674239400; dashboard retains its distinct 1672425000 cutoff. Legacy global successful/cancelled totals and mixed global-ticket/filtered-table guest summary are explicitly labelled.
- Cancelled orders still consume capacity, matching the source. New Year ticket capacity uses table_of_ten, falling back to 300, with minimum two tickets. The source's larger-table form permits up to 13 guests despite the historical table_of_twelve field name.
- Booking balances use integer pence. Manual admin total/paid overrides remain available; client-supplied balances/totals for drinks are recomputed. Zero decimal-string balances are excluded from overdue results.
- Cheese boards cost GBP29.50 each, quantity 0..20, and are disabled for 31 December menus. Changing quantity replaces the previous charge instead of compounding it.
- A saved food/drinks submission stays linked to its original booking. Booked event dates/types cannot be changed or deleted, avoiding orphan records. Booking allocation takes an event row lock.
- Status changes use allowlists and explicit values. Missing-column toggles, arbitrary SQL field writes, runtime schema changes and commented/dead source actions were not reproduced.
- Original files and source records are read-only. No source theme, CSS or HTML structure was copied. Source business catalogues, export mappings and financial calculations were retained in Laravel services/configuration.

See DATABASE_MIGRATION.md for the future import process, PAYMENT_INTEGRATION.md for deferred gateways, and TESTING_REPORT.md for verification and acceptance limits.

## Follow-up review of the original requirements

- Order forms now fetch authenticated availability with loading/error states, exclude the edited booking correctly, switch ticket/table controls by event type and show calculated totals while retaining manual amount overrides.
- Event edits lock the event row and reject capacities below existing allocations. Booking edits cannot reduce the guest count below submitted food-menu counts.
- New Year confirmation emails bypass the Christmas template. Christmas and reminder template behavior remains covered separately.
- Order, food and drinks controllers now call service methods for all retrieval/form/list workflows; their repositories are private service dependencies.
- Pages and email templates now display sanitized formatted previews in sandboxed frames, with external resources, scripts, active forms and navigation removed. Escaped original HTML remains available for inspection.
- Admin forms guard repeated browser submissions and restore buttons when returning through browser history.
- The read-only legacy:preflight command passed against all 17 confirmed SQL table/column definitions. Import/write mode and media copying remain subject to the separate identity/media mapping and approval described in DATABASE_MIGRATION.md.

Actual payment/refund execution, legacy record/media import, authenticated source-admin acceptance and real SMTP/venue device testing remain pending. The first two are intentionally deferred by the user's instructions; inactive modules with absent schema remain excluded rather than invented.
