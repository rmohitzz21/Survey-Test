# Phase 11 — Holidays · Announcements · Notes

## Goal

Migrate three more staff/auth APIs onto Controller → Service → Policy → Repository + `JsonApiGate`.

## Holidays (`calendar_holidays`)

- Staff list; Admin save/delete
- Failures use `error` (not `message`) via `ServiceResult::failError()`
- Actions: `list`, `save`, `delete`

## Announcements

- Auth list / `markSeen`; Admin `post` / `edit` / `delete`
- Schema ensure for `announcements` + `announcement_reads`

## Notes (`call_notes`)

- Private per-account notepad: `list`, `create`, `update`, `delete`

## Domain APIs on the stack (through Phase 11)

Inquiry · FollowUp · Account · Leave · Notification · Category · Holiday · Announcement · Note

## Follow-on

- Warnings / Messages / Resources: **Phase 12** (`docs/PHASE12_WARNINGS_MESSAGES_RESOURCES.md`)

## Still procedural

`teams.php`, `upload.php`, `admin-dashboard.php`, auth (`login`/`logout`/`signup`), `serve.php`, `ping.php`

## Verify

```bash
C:\xampp\php\php.exe tests\inquiry-layer-test.php
```
