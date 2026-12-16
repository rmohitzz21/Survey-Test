# Phase 2 — Database foundation

5 December 2026. Additive sales-register schema on disposable staging. Portal `sp_work` was initially left untouched; it was later migrated locally during Phase 3 so `public/api/companies.php` could run against the app PDO (75/116/6 preserved; see Phase-3 doc).

## Working decisions (Phase 2 unblock)

Recorded when the owner directed “go with phase 2” after the Phase 1 review gate. Treat as approved for subsequent phases unless revised:

1. **Launch cardinality:** one launched project per sales inquiry (`UNIQUE` nullable `inquiries.source_sales_inquiry_id`). Direct-created projects keep a NULL source. Concurrent/retry launches must resolve to the existing project (API behaviour in Phase 6).
2. **Legacy `Internal` (6 inquiries / 12 steps):** preserve IDs and steps unchanged until Phase 8 classification/cutover. No retype in Phase 2.
3. **Register access:** staff-only registers; Members scoped to owned/assigned/granted; Admins manage/launch; no Client access by default. Enforced in API phases — schema only here.

## Delivered

| Item | Path |
|---|---|
| Migration | `database/migrations/20261205_001_sales_register_foundation.php` |
| Rollback SQL | `database/migrations/20261205_001_sales_register_foundation.rollback.sql` |
| Migrator | `app/Support/VersionedMigrator.php` |
| CLI | `bin/migrate-versioned.php --database=sp_work_phase…` |
| Acceptance test | `tests/phase2-schema-test.php` |

### New tables

`companies`, `company_emails`, `company_services`, `sales_inquiries`, `sales_inquiry_assignees`, `sales_activities`, `sales_attachments`, plus tracking `schema_migrations`.

Display IDs (CO-/INQ-) are derived from auto-increment keys in later API layers — not `MAX(id)+1`.

### Altered

`inquiries.source_sales_inquiry_id` INT UNSIGNED NULL, unique, FK → `sales_inquiries(id)` ON DELETE SET NULL.

## Targets tested

| Role | Database | Notes |
|---|---|---|
| Portal | `sp_work` via `includes/db.php` | Originally 24 tables; Phase 2 applied locally in Phase 3 enablement |
| Clean migrate | disposable `sp_work_phase2_clean_*` | base `sp_run_schema_update` then versioned migrate |
| Restored migrate | disposable `sp_work_phase2_restored_*` | clone of `sp_work_phase1_c4efe869e4` |
| Durable staging (kept) | `sp_work_phase2_sales_foundation` | Phase 1 clone + Phase 2 migrate; for Phases 3–7 |
| Rollback rehearse | `sp_work_phase2_rollback_rehearse` | migrated then rolled back; dropped after pass |

Checkout at verification: `d8119b7` (`feature/inquiry-create-followup`).

## Acceptance results

### `php tests/phase2-schema-test.php`

**55 passed, 0 failed** (executed).

Covered: portal isolation; clean + restored apply; idempotent re-run; FK rejects; duplicate email/service/active assignee rejects; activity/attachment one-parent checks; one-launch uniqueness; NULL source direct project; preserved 75/116/6 Internal IDs on restored clone.

### Rollback rehearsal

**Passed.** After rollback SQL: inquiries=75, steps=116, `source_sales_inquiry_id` absent, `companies` absent, migration version row removed.

### Recovery procedure

1. Open only a disposable `sp_work_phase*` schema (confirm `SELECT DATABASE()`).
2. Apply `20261205_001_sales_register_foundation.rollback.sql` statement-by-statement (skip `--` comments).
3. Re-count inquiries/steps and confirm the source column is gone.
4. Re-apply with `php bin/migrate-versioned.php --database=<staging>` if needed.

Do not run rollback against `sp_work` or production without an authorized cutover plan.

### Regressions re-run after Phase 2 work

| Check | Result |
|---|---|
| `node tests/board-scope-test.js` | passed |
| `node tests/calendar-test.js` | passed |
| `node tests/month-scope-test.js` | passed |
| `node tests/reports-view-test.js` | passed |
| `node tests/search-test.js` | passed |
| `node tests/teams-test.js` | passed |
| `node tests/warnings-test.js` | passed |
| `php tests/portal-pages-test.php` | passed |
| `php tests/schema-guard-test.php` | passed |

Browser Playwright smoke and feature-integration API tests were **not** re-run in this Phase 2 pass (schema-only; no portal URL change). Marked skipped for Phase 2 scope, not passed.

## Reconciliation

Restored staging after migrate: inquiry IDs identical to pre-migrate ordered list; 75 inquiries; 116 steps; 6 Internal. Portal `sp_work` remained 24 tables / 75 inquiries without `source_sales_inquiry_id`.

## Untested / next

- Applying Phase 2 to portal `sp_work` (requires `--confirm-app-db` and owner authorization).
- API create/list (Phase 3–4).
- Attachment binary round-trip (tables empty in baseline; Phase 7).

## Next executable step

**Phase 3 — Sales Team backend and API** against `sp_work_phase2_sales_foundation` (separate PDO; do not repoint local portal).
