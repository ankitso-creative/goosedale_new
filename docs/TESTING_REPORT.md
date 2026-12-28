# Migration testing report

Verified on 28 December 2026. Source E:\xampp\htdocs\well-known and the confirmed Downloads/goosedale_event (2).sql export remain read-only. Laravel uses goosedale_laravel. Test data uses only goosedale_event_testing and rolls back transactions.

## Final automated results

| Check | Result |
| --- | --- |
| Full suite, project PHP 8.5.14 | 92 passed, 655 assertions |
| Full suite, XAMPP PHP 8.5.13 | 92 passed, 655 assertions |
| Composer validate --strict | Passed |
| Composer check-platform-reqs, both PHP runtimes | Passed |
| Composer security audit / final lock refresh audit | No security vulnerability advisories |
| Laravel version | 13.49.0 |
| PDF / QR libraries | Dompdf 3.1.6; Endroid QR Code 6.4.0 |
| Vite production build | Passed |
| Pint --dirty --format agent | Passed |
| Blade view compilation | Passed |
| Legacy schema + reset token + lookup index migrations | Applied to isolated target and test databases |
| AdminSeeder | Existing administrator detected; credentials unchanged |
| Source controller hash comparison | 16 unchanged; 0 changed |

Composer resolution targets platform.php 8.5.13 while the existing root constraint remains ~8.5.13. No package versions were changed by the final lock-metadata refresh. Actual runtime platform checks remain enabled. vendor/composer/platform_check.php was never edited manually, and no ignored platform requirements were used.

Required PDF/QR extensions DOM, SimpleXML and iconv are declared explicitly. Native SVG QR rendering avoids a GD requirement. The existing application extensions and PHP package requirements pass on both runtimes. The services require writable private storage/cache and bundled fonts; no root access, paid service or external PDF binary is used.

## Behavior exercised

Profile/admin guard, current-password checks, customer/admin separation, CSRF, safe password hashes, expiring one-use reset tokens, menu choice validation, content/recipient CRUD, settings and configured pagination, safe uploads, authorized downloads, source timestamp handling and event dependency protection are covered.

Booking tests exercise table/ticket availability, edit exclusion from capacity counts, over-capacity rejection, integer-pence balances, manual total/paid limits, bank transfer settlement, zero-balance overdue filtering, CSV details/formula protection, private QR/PDF keys and authorization/path rejection. Food/drinks tests exercise booking links, valid menu choices, dietary data, cheese replacement calculations/status, source drink catalogues, computed totals, overpayment rejection, PDFs, exports and queued confirmations. Financial XLSX tests open four sheets and verify booking plus drinks totals/received/balance cells with non-empty fixtures.

Refund tests exercise authentication, amount validation, hard disabled execution, unchanged booking attributes and no outbound HTTP. Changing provider/configuration does not simulate a success. Booking/email log tests use mail/queue fakes; no actual mail or payment provider was contacted.

## Independent PDF and browser checks

Generated ticket, food menu and drinks PDFs were parsed with PDF.js, their text extracted and pages rasterized successfully. A QR decoder scanned the rasterized ticket PDF and recovered the exact legacy name/newline/three-tabs/ticket-count payload. The ticket has one landscape page, 669 by 539 points. Food/drinks samples each rendered on one A4 page. This verifies printable document rendering; no physical printer or venue scanning device was used.

An authenticated headless Chrome check visited eight live Laravel admin pages. Table-row creation, guest-row creation, event-specific drinks catalogue switching and the mobile sidebar were exercised. The follow-up check exercised event availability/ticket-table switching and the GBP644.00 total / GBP480.00 balance estimate using a mocked availability response, plus repeated browser submission prevention. At width 390px the document width stayed 390px, all 14 navigation links were available in the scrolling sidebar, and there were zero JavaScript exceptions. This check did not create business records.

The live public CodeIgniter page was fetched over HTTPS using the local Apache certificate as the trust anchor. Authenticated source-admin interactive acceptance was not performed because no authorized source-admin session was provided; code/schema review and synthetic tests are not a claim of full real-record parity.

## Data and remaining acceptance work

The isolated target contains one preserved administrator and zero legacy customers, orders, food submissions or drinks orders. The SQL export was not imported. Source file-copy/import commands are not enabled. No original files, original records or existing administrator credentials were deleted or overwritten.

Provider selection, gateway adapters, sandbox credentials, transaction/provider reconciliation, partial/full refund semantics and sandbox acceptance remain deferred by the user's explicit instruction. Inactive blog/condition-report/nested-leads tables are absent from the export. Formatted content previews retain the original stored HTML while rendering only allowed text/table markup inside sandboxed frames. Legacy data/media migration, authenticated legacy workflow comparison, real SMTP delivery and physical venue scanning/printing require their own acceptance steps. See MIGRATION_TRACKER.md and PAYMENT_INTEGRATION.md.

## Follow-up original-prompt review

Nine additional tests cover edit-aware availability validation/access, table/ticket capacity reductions, submitted-menu guest-count protection, safe formatted previews, Christmas/New Year email template selection and the read-only migration preflight. The preflight confirmed all 17 reference table definitions have their columns present in goosedale_laravel; it does not claim row/type/relationship reconciliation. Source controller hashes still show 16 unchanged and zero changed. Existing administrator count remains one and legacy booking count remains zero.
