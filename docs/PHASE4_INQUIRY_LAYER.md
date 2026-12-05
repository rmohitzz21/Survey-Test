# Phase 4 — Composer + Inquiry vertical slice

## Goal

Introduce **PSR-4** (`App\`) and the first domain stack:

**Policy → Repository → Service**, without a big-bang rewrite of `includes/functions.php`.

## What landed

| Piece | Role |
|-------|------|
| `composer.json` | `App\` → `app/` PSR-4 |
| `app/Bootstrap/autoload.php` | Composer vendor autoload, or fallback SPL loader |
| `app/Policies/InquiryPolicy.php` | List / access / delete authorization |
| `app/Repositories/InquiryRepository.php` | List, resolve id, cascade delete (wraps legacy helpers) |
| `app/Services/InquiryService.php` | `listFor()`, `delete()` orchestration |
| `app/Support/ServiceResult.php` | `{ok, message, http, data}` for API boundary |

## Wired endpoints

- `GET public/api/inquiries.php` → `InquiryService::listFor()`
- `POST public/api/inquiry.php` action `delete_inquiry` → `InquiryService::delete()`

Create moved in **Phase 5** (`docs/PHASE5_INQUIRY_CREATE.md`). Stage / steps still live in the procedural `inquiry.php` API.

## Autoload

`public/api/_bootstrap.php` loads `app/Bootstrap/autoload.php`.

Optional (recommended on deploy):

```bash
composer dump-autoload -o
```

Without Composer, the fallback loader still resolves `App\*` from `app/`.

## Why wrap, not copy SQL

Behavior stays identical to Phase 3 while call sites move behind a service boundary. Next slices (create inquiry, stage change) can grow the same three classes, then SQL can migrate into the repository when stable.
