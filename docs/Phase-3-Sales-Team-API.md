# Phase 3 — Sales Team backend and API

5 December 2026. Company register API on Controller → Service → Policy → Repository.

## Working rules applied

- Staff only (`JsonApiGate::staff` + `sales_team` page `staff_only`).
- Admin sees all companies; Members see created/handled by self or view-grant subjects.
- Read grants do not authorize edits.
- Outreach (`outreach_result`) is separate from New Inquiry result.
- Max four emails; sort_order 0 is primary; services unique per company.
- Create/update saves profile + emails + services + activity in one transaction.

## Delivered

| Layer | Path |
|---|---|
| API | `public/api/companies.php` |
| Controller | `app/Controllers/CompanyController.php` |
| Service | `app/Services/CompanyService.php` |
| Policy | `app/Policies/CompanyPolicy.php` |
| Repository | `app/Repositories/CompanyRepository.php` |
| Download | `public/api/serve.php?sales_attachment_id=` |
| Page gate | `includes/portal/pages.php` (`sales_team` staff_only) |
| Tests | `tests/phase3-companies-api-test.php`, `tests/phase3-companies-http-gate-test.php` |

### Actions

`list`, `detail`/`get`, `create`, `update`, `outreach`/`set_outreach`, `history`, `upload`, `delete_attachment`.

Display codes: `CO-000001` style from auto-increment id.

## Databases

| Target | Use |
|---|---|
| `sp_work_phase2_sales_foundation` | Service-layer acceptance (42 checks) |
| `sp_work` | Phase 2 schema applied locally so portal HTTP API works; 75 inquiries / 116 steps / 6 Internal preserved |

Checkout: `d8119b7` lineage on `feature/inquiry-create-followup`.

## Acceptance results

| Check | Expected | Actual | Status |
|---|---|---|---|
| `php tests/phase3-companies-api-test.php` | create/reload, validation, scope, rollback, outreach, files | **42 passed, 0 failed** (staging) | passed |
| `php tests/phase3-companies-http-gate-test.php` | anon 401, client 403, staff reaches API | **4 passed**; staff list **200 ok** | passed |
| HTTP create + detail + outreach (member session) | ok + reload | **5 passed** after unpack fix; rows cleaned up | passed |
| Fix: string-key array unpack in create/update | HTTP 500 → ok | fixed in `CompanyService` | passed |
| board-scope, search, portal-pages, SchemaGuard | pass | passed | passed |
| Browser Sales Team UI wired to API | Phase 5 | not run | skipped |

### Coverage notes

- Successful save/reload, invalid inputs, duplicate emails, max-four emails: **passed** (service).
- Failed child write (invalid handler FK) with rollback: **passed**.
- Unauthorized view/edit/upload and out-of-scope list: **passed**.
- File upload, policy download gate, delete: **passed** (service + disk).
- Client HTTP 403 / anon 401: **passed**.

## Untested / blockers

- UI still uses preview arrays (Phase 5).
- View-grant positive path (member seeing another's company via grant) not separately asserted; scope uses same grant helper as inquiries.
- Production deploy of schema not authorized.

## Next

**Phase 4 — New Inquiry backend and API** on the same schema (`sales_inquiries`, assignees, activities, attachments).
