# Phase 6 — Launch Project + Internal Task

5 December 2026. Convert a sales inquiry into one Client Project; enforce Internal Task due rules; retries return the existing launch.

## Delivered

| Piece | Path |
|---|---|
| Launch API | `sales-inquiries.php` action `launch`; `inquiries.php` `action=launch` |
| Service | `InquiryService::launchFromSales()` (+ Internal due-time gate on `create`) |
| Policy | `SalesInquiryPolicy::canLaunch()` — Admin or sales creator/handler |
| Persistence | `inquiries.source_sales_inquiry_id` set on insert; unique → replay |
| UI | New Inquiry register **Launch Project** control; shows launched project id |
| Tests | `tests/phase6-launch-api-test.php` |

### Behaviour

- Launch creates `inquiry_type = Client Project` with company/subject/requirement from the sales inquiry + company profile.
- Assignees default to active sales assignees; first-task steps created per assignee.
- Successful launch writes a sales activity and sets sales `result` to `PM assigned` (unless already Won/Lost).
- Concurrent / lost-response retries resolve to the same project (`replayed: true`).
- Direct Create Task (Internal Usage) requires due date = today (UI) and **due time** (server).
- Direct projects keep `source_sales_inquiry_id = NULL`.

## Acceptance

| Check | Result | Status |
|---|---|---|
| Phase 6 service suite | **28 passed, 0 failed** | passed |
| Inquiry layer regression | all passed | passed |
| Launch outsider denied | 403 | passed |
| One launch + retry idempotent | same project id | passed |
| Internal without due time rejected | 400 | passed |

## Next

**Phase 7 — Full staging business journey** — done; see `docs/Phase-7-End-to-End-Journey.md`.
