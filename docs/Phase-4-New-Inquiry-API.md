# Phase 4 — New Inquiry backend and API

5 December 2026. Sales inquiry register API with assignments, workflow updates, remarks, and files.

## Delivered

| Layer | Path |
|---|---|
| API | `public/api/sales-inquiries.php` |
| Controller | `app/Controllers/SalesInquiryController.php` |
| Service | `app/Services/SalesInquiryService.php` |
| Policy | `app/Policies/SalesInquiryPolicy.php` |
| Repository | `app/Repositories/SalesInquiryRepository.php` |
| Migration | `database/migrations/20261205_002_sales_inquiry_idempotency.php` (`client_request_id`) |
| Download | `serve.php?sales_attachment_id=` (inquiry parents) |
| Page gate | `new_inquiry` → `staff_only` |
| Tests | `tests/phase4-sales-inquiries-api-test.php` |

### Actions

`list`, `detail`, `create`, `assign`/`reassign`, `add_update`, `admin_remark`, `team_reply`, `history`, `upload`, `delete_attachment`.

Display codes: `INQ-000001`. Creators/assignees stored by `accounts.id`. Companies linked by `company_id`.

### Behaviour covered

- Create with two assignees → one inquiry + two `is_original` rows.
- Reassign ends active periods and opens new ones; **original Assign To** names remain.
- Workflow updates set `result` (clients treat result as read-only display).
- Admin remarks Admin-only; team replies for creator/handler/assignee.
- `client_request_id` unique → lost-response retries return the same inquiry (`replayed: true`).
- Last Update from `updated_at`.

## Targets

| DB | Role |
|---|---|
| `sp_work_phase2_sales_foundation` | Service acceptance |
| `sp_work` | Portal HTTP + migration 002 applied; 75/116/6 preserved |

## Acceptance

| Check | Result | Status |
|---|---|---|
| Service suite | **36 passed, 0 failed** | passed |
| HTTP suite (anon/client/create/retry) | **9 passed, 0 failed** | passed |
| Phase 3 companies regression | re-run after Phase 4 | passed |
| Phase 2 schema test | re-run | passed |
| UI wired to API | Phase 5 | done — see `docs/Phase-5-Register-UI.md` |

## Next

**Phase 6 — Launch Project + Internal Task** (convert sales inquiry → project; internal task create/due; launch retry).
