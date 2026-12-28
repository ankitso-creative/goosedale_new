# Legacy schema and future data migration

> Source: E:\xampp\htdocs\well-known. Modules: application\modules. Authoritative SQL: C:\Users\pc\Downloads\goosedale_event (2).sql. Laravel target: E:\xampp\htdocs\goosedale_new, database goosedale_laravel. No legacy records imported.

## Verified database separation

The confirmed SQL file is the authoritative reference. The '(2)' suffix belongs to the export filename; its internal database header and CI configuration name goosedale_event. There is no requirement to create a database literally named 'goosedale_event (2)'. The export was read, never executed or imported.

With explicit user approval, the existing Laravel foundation tables and their records were copied from the previously shared local database into goosedale_laravel. Laravel's ignored .env now selects this isolated target. APP_KEY and administrator data were preserved. The original project, original database and SQL file were not changed. Private pre-isolation backups remain under ignored .backups; exclude these from deployment.

## Applied Laravel migrations

- 2026_12_28_103455_create_legacy_reference_tables: 17 schema-only legacy tables, preserving identifiers, signed keys, lengths, precision, nullability, defaults and original indexes. Portable utf8mb4_unicode_ci replaces dump-specific collations. Existing tables cause a refusal rather than being overwritten.
- 2026_12_28_105410_create_customer_password_reset_tokens_table: separate native reset tokens for legacy customers, independent of admin authentication.
- 2026_12_28_112858_add_admin_lookup_indexes_to_legacy_tables: non-unique indexes for event/customer/status/menu/cheese/settings lookups. No business records are modified.

The export defines no foreign keys. Laravel services validate links and protect dependent records; no speculative foreign keys were added. Source code that tried to add comments/payment columns at request time was replaced by these reviewed migrations. The schema migrations were applied to goosedale_laravel and the isolated goosedale_event_testing database. Legacy tables contain no imported records.

## Separate future import process

1. Obtain separate approval for a snapshot hash, field/identity mapping, source-record selection and target backup. The current authorization covers functionality and schema only.
2. Stage a read-only snapshot. Do not run the whole SQL dump: it contains INSERT data and may contain database/session directives. Use an allowlisted parser or an independently provisioned read-only staging database.
3. Dry-run validation must report table counts, missing customers/events, duplicate emails/submissions, invalid amounts/statuses/serialized arrays, encoding problems and file references. Reports must omit passwords, credentials, payment payloads and private document content.
4. Preserve verified legacy IDs within the dedicated tbl_* tables, or maintain explicit source-ID mappings if collisions exist. Import parents before dependent bookings, menus, drinks, logs and payment references. Use transactions/checkpoints and source-identity uniqueness for restart safety.
5. Keep tbl_admin and tbl_users separate. Existing Laravel admins must not be overwritten or customers promoted. Legacy password migration needs an explicit reset/rehash plan; do not migrate MD5 as a new supported login scheme or email plaintext passwords.
6. Copy media through an independent reviewed utility confined to the approved source uploads root. Reject traversal/symlinks, generate destination keys, verify size/hash and keep original files unchanged. Sensitive PDFs belong on private storage and require an authorized download route.
7. Reconcile booking/discount/paid/pending/cheese/drinks totals, menu guest counts and provider transaction references. Quarantine ambiguities instead of silently changing records.
8. Compare source/target counts and financial reports in isolation, perform acceptance testing, and obtain explicit cutover approval. No import, deployment, destructive rollback or source cleanup follows automatically from this document.

An import write command is deliberately not enabled. Credentials and SQL backups are excluded from tracked application code and public storage.

## Read-only preflight

The CLI command below reads the confirmed SQL export as text, computes its SHA256, checks the 17 allowlisted table definitions against the target column names and reports existing target row counts. It never executes SQL from the file or writes/imports records:

```powershell
php artisan legacy:preflight --source-sql="C:\Users\pc\Downloads\goosedale_event (2).sql" --no-interaction
```

The confirmed export passed this column-presence check with no missing tables/columns and zero legacy target rows. Snapshot SHA256: `8d8589a3f9cae5f8a5de69cc6cfe149feff1d49a1afa128657bafc23040fa4f1`.

Missing source definitions, unknown source tables, incomplete target columns and unreadable files return failure without mutation. This is preparation for the separately approved import process, not a row/relationship/type/default/collation reconciliation or an import write mode. Tests verify that destructive statements inside a fixture are never executed and source bytes remain unchanged.
