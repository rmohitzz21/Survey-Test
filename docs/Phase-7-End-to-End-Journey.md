# Phase 7 — Full staging business journey

5 December 2026. Trace company → sales inquiry → launch → Launch Project board across roles; reconcile existing portal work.

## Delivered

| Piece | Path |
|---|---|
| Journey suite | `tests/phase7-journey-test.php` |
| Staging target | `sp_work_phase2_sales_foundation` (service) |
| Portal target | `sp_work` (HTTP + count reconcile) |

### Covered path

1. Create company (emails/services) — Client denied.
2. Create sales inquiry (two assignees) → assignee update → admin remark — outsider/Client denied.
3. Company attachment upload.
4. Launch Project → board row with `source_sales_inquiry_id`; retry idempotent; sales result `PM assigned`.
5. Board visibility: creator, assignee, Admin yes; outsider/Client no.
6. Direct Internal Task still lands on board list.
7. Chain integrity company → sales → project; staging counts restored after cleanup.
8. UI wiring smoke (live Sales Team / New Inquiry / launch / staff_only).
9. Portal HTTP: same journey on `sp_work`; board GET includes launched id; Admin sees it; inquiries remain **75** after cleanup.

## Acceptance

| Check | Result | Status |
|---|---|---|
| Phase 7 service | **39 passed, 0 failed** | passed |
| Phase 7 UI smoke | **6 passed, 0 failed** | passed |
| Phase 7 HTTP | **18 passed, 0 failed** | passed |
| Portal inquiries reconcile | **75 → 75** | passed |
| Interactive browser (mobile/dark/second-account click-through) | API + static wiring covered; Playwright portal smoke **5 passed** | partial |

## Regressions re-run with Phase 7

Phase 2 schema **55**, Phase 6 **28**, portal-pages OK, board-scope all passed, Playwright Chromium smoke **5 passed** (13.6s).

## Next

**Phase 8 — Separate internal_tasks storage** (physical separation + legacy ID crosswalk), if approved.

## Isolated retest and Phase 8 preflight

On a disposable staging clone, 39 service, 6 UI wiring and 18 HTTP checks passed. The HTTP runner now requires an explicit loopback portal and matching disposable database. Its test-only p7-target.php probe must return SELECT DATABASE() from the same application connection. The service retest used ordinary Admin and requires an outsider fixture.

A signed-in Member created a company, selected two assignees, reloaded the saved inquiry and launched it. A second account viewed it at 390 px and switched to dark mode. Two synchronized PHP processes returned the same project ID with one linked database row. Project and step attachment uploads and downloads matched byte for byte. Seven JavaScript regression scripts, the portal page registry check and five Chromium smoke tests passed.

Browser testing exposed stale company options and a Launch button that remained after saving. The fixes refresh the active register, retain its reactive row object and read the assignee roster from the Alpine component scope. The board counter now matches its list filter and excludes unclassified legacy rows.

The read-only scripts/phase8-internal-preflight.sql returned identical IDs and dependency counts on disposable staging, durable staging and the local portal. Internal Usage has 17 parents, 21 steps, 21 history rows and one linked notification. Legacy Internal has six parents and twelve steps. Confirm their classification before cutover. The two earlier unmatched portal notification references remain a separate data-quality exception.
