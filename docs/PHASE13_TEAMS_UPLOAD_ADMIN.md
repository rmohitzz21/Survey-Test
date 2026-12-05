# Phase 13 — Teams · Inquiry Upload · Admin Dashboard

## Goal

Migrate the last large remaining domain APIs onto Controller → Service → Policy → Repository + `JsonApiGate`.

## Teams

| Actions | Notes |
|---------|--------|
| `list`, `save_team`, `delete_team` | Lead auto-member on create |
| `set_members` | Blocks drop if open tasks remain |
| `assign_task`, `task_status`, `delete_task` | Due text matches inquiry step shape |

Clients are blocked at the policy boundary.

## Inquiry upload (`upload.php`)

- Multipart inquiry attachments (`inquiry_id`) or step attachments (`step_id`)
- Auth: creator / step party / Admin
- Returns `saved` + `errors` (+ full inquiry list for inquiry uploads)

## Admin dashboard

- Read-only KPI snapshot for Admin+
- Same payload: open/overdue/closed, overdue list, by_owner, grant_viewers, etc.

## Domain APIs on the stack (15)

Inquiry · FollowUp · Account · Leave · Notification · Category · Holiday · Announcement · Note · Warning · Message · Resource · **Team** · **Upload** · **AdminDashboard**

## Follow-on

- Auth login/signup/logout: **Phase 14** (`docs/PHASE14_AUTH.md`)

## Still thin / special

`serve.php`, `ping.php` — file serving / heartbeat helpers

## Verify

```bash
C:\xampp\php\php.exe tests\inquiry-layer-test.php
```
