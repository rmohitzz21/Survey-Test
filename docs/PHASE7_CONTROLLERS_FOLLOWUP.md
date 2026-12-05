# Phase 7 — Controllers + Follow-up vertical

## Goal

1. Introduce thin **Controllers** so `public/api/*` only does auth/CSRF/dispatch.
2. Apply the same Policy → Repository → Service stack to **follow-ups**.

## Controllers

| Class | Used by |
|-------|---------|
| `App\Controllers\InquiryController` | `public/api/inquiries.php`, `public/api/inquiry.php` |
| `App\Controllers\FollowUpController` | `public/api/followup.php` |

Controllers call Services and return `ServiceResult` — no SQL, no auth rules.

## Follow-up stack

| Layer | Class |
|-------|-------|
| Policy | `FollowUpPolicy` — complete / delete / loadAll |
| Repository | `FollowUpRepository` |
| Service | `FollowUpService::handleAction()` |
| Controller | `FollowUpController` |

Actions: `add`, `complete`, `delete`, `load`, `loadAll` — same JSON as before.

## Layout

```text
public/api/*.php          → auth + CSRF + Controller
app/Controllers/*         → HTTP adapter
app/Services/*            → orchestration
app/Policies/*            → authorization
app/Repositories/*        → persistence
```

## Follow-on

- Accounts vertical: **Phase 8** (`docs/PHASE8_ACCOUNTS.md`)

## Verify

```bash
C:\xampp\php\php.exe tests\inquiry-layer-test.php
```
