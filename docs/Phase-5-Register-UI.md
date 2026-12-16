# Phase 5 — Wire Sales Team and New Inquiry UIs

5 December 2026. Drop preview seed arrays; call live `companies` and `sales-inquiries` APIs; select companies by ID.

## Delivered

| Surface | Change |
|---|---|
| `views/sales-team.php` | `salesTeamUi()` loads/saves via `api/companies.php` (`list`, `detail`, `create`, `update`, `outreach`, `upload`); `x-init="init()"`; loading empty state |
| `views/new-inquiry.php` | `newInquiryUi()` loads via `api/sales-inquiries.php` + `api/companies.php`; create/update/remark/upload wired; Add Inquiry company `<select>` uses `company_id`; `client_request_id` on create |

### Behaviour

- Company pickers use numeric `company_id` (no name matching).
- Inquiry result stays display-driven; workflow updates call `add_update` (result set server-side).
- Original Assign To comes from `original_assign_to`; active handlers from `assign_to`.
- Requirement text is create-time only (no update API yet); view loads from `detail`.
- Admin remark / team reply use separate actions; company edit uses companies API.

## Acceptance

| Check | Result | Status |
|---|---|---|
| Static wiring smoke (10 checks) | all passed | passed |
| PHP lint sales-team + new-inquiry | no syntax errors | passed |
| Phase 3 companies regression | **43 passed, 0 failed** | passed |
| Phase 4 inquiries service | **36 passed, 0 failed** | passed |
| Phase 4 inquiries HTTP | **9 passed, 0 failed** | passed |
| Browser register journey (reload, second account, mobile/dark) | API + UI wiring covered in Phase 7; interactive Playwright tour optional | partial |

## Next

Phases 6–7 done. See `docs/Phase-6-Launch-Project.md` and `docs/Phase-7-End-to-End-Journey.md`.
