# Inquiry Portal · 16 December 2026 retest

This supersedes the original release hold for the local upload failure. Production remains untested.

## Verification

- All 42 PHP and JavaScript suites exited successfully on local XAMPP. The HTTP tests used a disposable portal and test accounts. Test copies pointed staging and portal connections at the isolated database. The schema suite used separate clean and restored databases.
- Six updated suites passed. Phase 2, Phase 3, Phase 4, backend integrity and four-feature smoke now check live counts against captured baselines or verify the target database. Fixed snapshot checks remain for the historical fixture. The smoke test checks launch from its board. Reports checks the four current metric bindings and removal of the old guide.
- Drive had committed before the duplicate check finished. Upload now commits once after successful processing. The new opt-in Playwright test verified HTTP 200, one saved item and byte-identical downloads for 6 bytes and 1,048,582 bytes split over two requests. Run drive.spec.js with SP_DRIVE_TEST=1 and disposable local member credentials.
- Additional authenticated checks passed for folder creation, admin visibility, rename, share, access restrictions, move, delete, attendance access and announcement upload. Master Admin ran the combined update twice on the isolated installation with zero errors.
- Restored a backup of sp_work into a separate database before applying repairs locally. Local counts remain 80 inquiries and 121 steps. Ten migrations recorded, none pending. Both Test leads remain. Email row 20 is in lead_email_archive and company 19 retains the address. Company 20 needs a distinct email if retained.
- Steps 10, 11 and 12 matched the same date and clock on their parent. Tasks SP-2026-005, SP-2026-007 and SP-2026-008 and steps 8, 9 and 13 use the 23:59 fallback. These are estimates. Review deadline_repair_log before relying on historical lateness metrics.

## Server rollout

1. Back up the live database and application files. Pause writes. This ZIP patches an existing compatible portal with the same bootstrap, authentication and database configuration. It is not a full application installer.
2. Extract at the application root containing app, includes, database and public. If the web root is named public_html, map the contents of public there and keep the other folders one level above it. Preserve server credentials, storage and uploads. Do not expose the ZIP or database backup under the web root.
3. Sign in as Master Admin. Open /update-live-db.php, verify the database name, review the deadline fallback policy and type UPDATE. The updater checks the files and shared addresses, runs the legacy schema update and then pending versioned migrations. The database user needs DDL, view and trigger privileges.
4. For duplicate email warnings, review the reported company IDs, correct the conflicting email links and retry. The local Test lead repair is deliberately excluded. If an error occurs, keep writes paused. DDL can commit partially. Resolve the reported cause and retry or restore the matching database and file backups.
5. Require zero errors and no pending migrations. Check /migrate-versioned.php, review deadline_repair_log, and verify lead creation, inquiry assignment, project launch, internal deadlines and Drive upload/download before resuming traffic. Server limits and privileges were not tested.

## Test configuration

Set SP_ADMIN_PASSWORD, SP_MEMBER_PASSWORD and SP_CLIENT_PASSWORD in the test process environment for the isolated portal accounts before running the HTTP journey tests. Keep credentials outside version control.
