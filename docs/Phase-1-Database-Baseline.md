# Phase 1 database baseline and design review

5 December 2026, 10:58 IST. Engineering baseline verified. Business decisions awaiting owner review are listed below.

## Restore and reconciliation

Restored the supplied D:/Download/sp_work.sql into a newly created local staging schema, sp_work_phase1_c4efe869e4, on MariaDB 10.4.32. The application continues to point to sp_work. Captured each database in a read-only consistent transaction. All 24 table names and row counts matched. Every inquiry ID, stored type and per-inquiry count of steps, stage history, follow-ups, inquiry attachments, notifications and step attachments matched across the two captures. This verifies the listed measures, not every text field or uploaded file.

| Stored type | Inquiries | Steps | Stage history | Follow-ups | Linked notifications |
|---|---:|---:|---:|---:|---:|
| Client Project | 52 | 83 | 28 | 8 | 24 |
| Internal Usage | 17 | 21 | 21 | 0 | 1 |
| Internal | 6 | 12 | 0 | 0 | 0 |
| Total | 75 | 116 | 49 | 8 | 25 |

Both inquiry and step attachment tables were empty. No unmatched nonempty references were found in the six checked relationships. Notifications without an inquiry link are excluded from the linked count. Physical upload contents were outside this restore.

**Legacy type issue.** The earlier estimate of 69 counted only the two expected type strings. The board list matches exact types, while boardCounts groups every value other than Internal Usage with client projects. As a result the six Internal records can increase a client counter without appearing in either board list. Preserve their six IDs and twelve steps. Confirm their classification before changing data or performing the internal-table split.

## Target ownership and relationships

| Module | Main record and owner | Key and links |
|---|---|---|
| Sales Team | Company profile. Record the creating staff account and current handling account. | New database-generated primary key, displayed as CO-000123. One company can receive many inquiries. |
| New Inquiry | Incoming request. Keep the session creator, current handler and original assignees separately. | New generated key, displayed as INQ-000456. Require a company FK. Assignment periods reference accounts.id. |
| Launch Project | Existing inquiry of type Client Project. Preserve creator, current owner and separate steps. | Preserve existing inquiry IDs, including demo formats. Add nullable source_sales_inquiry_id for conversion. Keep old project IDs resolvable. |
| Internal Task | Existing internal workflow. Assignees own their individual steps. | Use shared storage initially. Target a distinct internal_tasks parent for the requested physical separation, with an IT-000312 style ID and a legacy ID crosswalk. Migrate dependent records in Phase 8. |

Phase 2 adds companies, company_emails, company_services, sales_inquiries, sales_inquiry_assignees, sales_activities and sales_attachments. Store activities and attachments against exactly one valid parent. Keep original assignment history when ownership changes. Use DATE for new business dates and timestamps for events. Preserve existing project date formats until a separately tested conversion.

**Proposed launch rule.** Allow one project per sales inquiry and many inquiries per company. A unique nullable source link permits directly created projects. Conversion should be transactional and a retry should return the original project. If delivery routinely splits a request across projects, approve one-to-many before introducing the unique constraint.

## Proposed register access for business review

| Actor | Read | Write |
|---|---|---|
| Client | No access to internal sales registers by default. | None. |
| Approved staff member | Assigned or owned records, plus records explicitly granted for viewing. | Create records. Creator or handler edits core details. Active assignees can add work updates and team replies within scope. |
| Admin | All register records. | Manage assignment and workflow, add admin remarks and launch eligible inquiries. |
| Master Admin | All register records. | Admin capabilities plus any separately authorized permanent deletion. |

Proposed launch authority also includes the inquiry creator or current handler. Read grants alone do not authorize edits. Downloads must follow parent access. Existing preview entries allow Client route access, so staff-only route and API enforcement must be agreed before connecting real data. Existing project policies continue to apply to project records. See app/Policies/InquiryPolicy.php, includes/portal/pages.php and includes/portal/app-script.php (boardScopedInquiries, boardCounts).

## Review gate

**Resolved for Phase 2 unblock (5 Dec 2026):** owner directed continuation with the proposed defaults. Recorded in `docs/Phase-2-Database-Foundation.md`: one launch per sales inquiry; six `Internal` rows preserved until Phase 8; staff-only register access matrix. Four separate main records remain the end state. Retain the staging restore for integration testing. No new business tables were applied to portal `sp_work` in Phase 1.

## Evidence

The private local evidence directory holds baseline.json and two TSV manifests with one row per inquiry. Each TSV records ID, type and six linked-record counts. The manifests contain no contacts or message text. The digest below covers ordered data rows with LF endings and excludes the TSV header.

- Evidence folder: `C:\Users\Survey Pacific\AppData\Local\SurveyPacific\phase1\sp_work_phase1_c4efe869e4`
- Dump SHA-256: `b586dd46ef16e66a41741613cc4708d6a338d9698f6a480b51c1b2891073b43e`
- Matching manifest digest: `0ff6534cc326f04d83a4377ede886ffdb4e1b9387fca89b5079ea1ea08e91023`

### Table counts in both databases

| Table | Rows |
|---|---:|
| accounts | 9 |
| announcement_reads | 4 |
| announcements | 4 |
| calendar_holidays | 0 |
| call_notes | 3 |
| chat_group_members | 8 |
| chat_groups | 2 |
| follow_ups | 8 |
| group_messages | 5 |
| inquiries | 75 |
| inquiry_attachments | 0 |
| inquiry_steps | 116 |
| leave_requests | 6 |
| messages | 52 |
| notifications | 233 |
| project_categories | 2 |
| resources | 1 |
| stage_history | 49 |
| step_attachments | 0 |
| team_members | 7 |
| team_tasks | 0 |
| teams | 2 |
| user_view_grants | 8 |
| warnings | 69 |

## Verification at the end of every phase

For each phase, record the checkout, database target, commands, expected and actual results, failures, fixes, rerun results and untested items. Exercise writes and failure scenarios on disposable staging data. Run the affected feature checks and the shared regression suite. A required failure or skipped check keeps the phase open until resolved or explicitly accepted with its impact documented.

| Phase | Required evidence in addition to shared regressions |
|---|---|
| 1. Baseline | Restore the dump, reconcile IDs and linked counts, record legacy types, confirm roles and business decisions. |
| 2. Schema | Apply migrations on fresh and restored staging schemas. Verify existing IDs, constraints, indexes, duplicate rejection and repeat deployment. |
| 3. Sales API | Verify role-scoped reads, create/edit, email and service validation, rollback and file access through actual API endpoints. |
| 4. Inquiry API | Verify creation with multiple assignees, original assignment retention, history, retry behavior and rollback. |
| 5. Registers | Verify browser entry through reload and second-account access, error recovery, search, mobile, dark mode and navigation. |
| 6. Launch and internal work | Verify conversion, concurrent launch retries, task creation, due rules, closure and direct project creation. |
| 7. End to end | Trace company to inquiry to project, test every supported role and reconcile existing work. |
| 8. Internal migration | If approved, reconcile every legacy ID and dependency before and after cutover, including file access and old links. |
| 9. Release | Exercise backup recovery and rollback on staging. Verify deployed version, smoke-test approved production flows, and review errors. |

### Phase 1 regression run, 5 December 2026

- Verified the supplied dump digest, all 24 saved table counts against each database, and both saved manifest digests.
- Passed all seven standalone JavaScript test scripts (board scope, calendar, month scope, reports, search, teams, warnings) and the PHP portal-page registry check.
- Playwright Chromium smoke suite: five passed, zero skipped. Covered login form, unauthenticated redirect, portal assets, authenticated admin portal and authenticated member portal. These were portal-load checks, not business-record creation or migration tests.
- Remaining Phase 1 items at original write-up: owner decisions. Those decisions were recorded as Phase 2 working defaults on 5 Dec 2026 (see Phase-2 doc).
