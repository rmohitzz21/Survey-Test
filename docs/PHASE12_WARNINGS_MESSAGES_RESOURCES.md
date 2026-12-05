# Phase 12 — Warnings · Messages · Resources

## Goal

Migrate three more APIs onto Controller → Service → Policy → Repository + `JsonApiGate`, including multipart upload paths.

## Warnings

- Staff list (own vs all for Admin); Admin `issue` / `revoke`
- Strike math: every 3 warnings → ₹500 (`WarningService::STRIKE` / `AMOUNT`)

## Messages

- `contacts`, `thread`, `send`, `sendFile` (multipart + `$_FILES`)
- Client↔Client messaging blocked in `MessagePolicy`

## Resources

- Auth list; Admin `upload` / `rename` / `delete`
- Multipart `files[]` with size/type checks via `sp_upload_ok`

## Domain APIs on the stack (12 verticals)

Inquiry · FollowUp · Account · Leave · Notification · Category · Holiday · Announcement · Note · Warning · Message · Resource

## Follow-on

- Teams / Upload / Admin dashboard: **Phase 13** (`docs/PHASE13_TEAMS_UPLOAD_ADMIN.md`)

## Still thin / special

`login.php`, `logout.php`, `signup.php`, `serve.php`, `ping.php`

## Verify

```bash
C:\xampp\php\php.exe tests\inquiry-layer-test.php
```
