# Phase 9 — Leave vertical + JsonApiGate

## Goal

1. Move `public/api/leave.php` onto Controller → Service → Policy → Repository.
2. Share session / auth / CSRF bootstrap via `App\Middleware\JsonApiGate`.

## Leave stack

| Layer | Class |
|-------|-------|
| Controller | `LeaveController` |
| Service | `LeaveService` (`list`, `request`, `decide`, `cancel`) |
| Policy | `LeavePolicy` |
| Repository | `LeaveRepository` (schema ensure + SQL) |

JSON contracts unchanged (`summary`, `pendingCount`, leave type metadata, etc.).

## Middleware

`App\Middleware\JsonApiGate`:

| Method | Use |
|--------|-----|
| `staff()` | Staff + body + CSRF on mutating methods |
| `auth()` | Any login + body + CSRF on mutating |
| `staffGetOrPost()` | inquiries list/create |
| `authGetOrPost()` | accounts GET/POST |

Wired on: `leave.php`, `inquiry.php`, `inquiries.php`, `followup.php`, `accounts.php`.

## Follow-on

- Notifications + Categories: **Phase 10** (`docs/PHASE10_NOTIFICATIONS_CATEGORIES.md`)

## Verify

```bash
C:\xampp\php\php.exe tests\inquiry-layer-test.php
```
