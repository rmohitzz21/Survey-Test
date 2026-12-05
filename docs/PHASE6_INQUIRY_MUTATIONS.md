# Phase 6 — Stage / steps via InquiryService

## Goal

Move **all** `public/api/inquiry.php` actions behind Policy → Repository → Service, leaving the HTTP file as CSRF + dispatch.

## Entry

```php
InquiryService::make($pdo)->handleAction($user, $action, $body);
```

## Actions covered

| Action | Service method |
|--------|----------------|
| `load_history` | `loadHistory` |
| `stage_update` | `stageUpdate` |
| `add_step` | `addStep` |
| `step_status` | `stepStatus` |
| `admin_remark` / `team_remark` / `step_remark` | matching methods |
| `step_instruction` | locked 403 |
| `delete_step` | `deleteStep` |
| `update_step_due` / `update_step_assignee` | matching methods |
| `delete_inquiry_attachment` / `delete_step_attachment` | matching methods |
| `delete_inquiry` | `delete` (Phase 4) |

JSON contracts are unchanged (including `openSteps` on stage complete 409, and `stepId` on add_step).

## Auth

`InquiryPolicy` now owns admin / creator / assignee / reject rules using the **user array role** (same as session `current_user()`), so unit tests do not need a live session.

## Follow-on

- Controllers + Follow-up stack: **Phase 7** (`docs/PHASE7_CONTROLLERS_FOLLOWUP.md`)
- Still procedural: uploads, accounts, leave, etc.

## Verify

```bash
C:\xampp\php\php.exe tests\inquiry-layer-test.php
```
