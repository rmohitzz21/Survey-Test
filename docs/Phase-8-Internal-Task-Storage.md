# Phase 8 internal task staging migration

Migration 20261205_003_internal_tasks was applied to sp_work_phase2_sales_foundation. A separate disposable copy of sp_work exercised the migration and portal tests. The normal sp_work schema has no internal_tasks table.

The staging backfill allocated stable IT codes for 17 Internal Usage and six legacy Internal records. The crosswalk preserves the original parent IDs and stored type. The staging board displays both groups as Internal Tasks. Shared workflow records in inquiries remain foreign-key anchors for history, reminders, steps and attachments. Database triggers maintain the task details, and the board reads those details through workflow_inquiries. The migration does not implement fully independent task writes.

| Check | Result |
|---|---|
| Backfill | 23 crosswalk entries, with matching IDs and dependency counts across the source and staging databases. |
| Internal storage | Field reconciliation, both ID formats, task creation, synchronized updates and deletion passed. The write fixture was rolled back. |
| Portal | Phase 7 service 39/39, UI wiring 6/6 and HTTP 18/18 passed. Signed-in browser journey, Reports access, five Chromium smoke tests and seven JavaScript suites passed. |
| Links and files | Legacy and IT links opened the same task. Inquiry and step downloads matched their uploaded bytes. |
| Rollback | On the disposable database, temporarily renaming workflow_inquiries restored the original read path. A deadline edit persisted through this rollback and appeared after the view was restored. Resolve IDs before issuing bulk updates. MariaDB rejects an update that reads internal_tasks in the same statement that activates its synchronization trigger. |

## Cutover

Use the staging migration and verification suite to rehearse against a fresh application backup before applying to the portal. Reconcile the crosswalk and dependent rows, then confirm authenticated create, edit, deep links and reports. Preserve the compatibility parents. The reversible application rollback keeps the typed table and triggers in place so newly allocated task IDs and writes survive. Removing the compatibility parents or making internal_tasks the sole write target requires a separate dependency migration.
