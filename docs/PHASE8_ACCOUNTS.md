# Phase 8 — Accounts vertical

## Goal

Move `public/api/accounts.php` onto Controller → Service → Policy → Repository.

## Stack

| Layer | Class |
|-------|-------|
| Controller | `App\Controllers\AccountController` |
| Service | `App\Services\AccountService` |
| Policy | `App\Policies\AccountPolicy` |
| Repository | `App\Repositories\AccountRepository` |

## Actions

`approve`, `reject`, `block`, `unblock`, `role_change`, `role_description`, `delete`, `direct_add`, `view_grants_map`, `save_view_grants`, plus **GET list**.

Auth rules preserved:

- Admin+ for the whole API
- Master Admin for role change / delete / direct add
- Cannot delete own account
- Duplicate email still returns `ok:false` with HTTP 200 (legacy contract)

View grants still use `load_view_grants_map` / `save_view_grants` from `includes/functions.php`.

## Follow-on

- Leave + shared middleware: **Phase 9** (`docs/PHASE9_LEAVE_MIDDLEWARE.md`)

## Verify

```bash
C:\xampp\php\php.exe tests\inquiry-layer-test.php
```
