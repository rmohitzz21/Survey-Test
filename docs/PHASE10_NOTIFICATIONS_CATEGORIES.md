# Phase 10 — Notifications + Categories

## Goal

Migrate two more procedural APIs onto Controller → Service → Policy → Repository, using `JsonApiGate`.

## Notifications

| Layer | Class |
|-------|-------|
| Controller | `NotificationController` |
| Service | `NotificationService` |
| Policy | `NotificationPolicy` |
| Repository | `NotificationRepository` |

- **GET** list (still calls `session_write_close()` in the entry script before querying)
- **POST** `mark_read` / `dismiss` / `clear_all`

## Categories

| Layer | Class |
|-------|-------|
| Controller | `CategoryController` |
| Service | `CategoryService` |
| Policy | `CategoryPolicy` (Admin+ for add/remove) |
| Repository | `CategoryRepository` (schema seed + Online/Offline) |

Actions: `list`, `add`, `remove`/`delete`. JSON contracts unchanged (`existed`, `removed`, etc.).

## Domain APIs now on the stack

Inquiry · FollowUp · Account · Leave · Notification · Category

## Follow-on

- Holidays / Announcements / Notes: **Phase 11** (`docs/PHASE11_HOLIDAYS_ANNOUNCEMENTS_NOTES.md`)

## Still procedural (later)

`upload.php`, `teams.php`, `resources.php`, `messages.php`, `warnings.php`, `admin-dashboard.php`, auth endpoints.

## Verify

```bash
C:\xampp\php\php.exe tests\inquiry-layer-test.php
```
