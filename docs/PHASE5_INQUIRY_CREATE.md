# Phase 5 — Inquiry create via Service

## Goal

Move **POST create** into the same Policy → Repository → Service stack as list/delete, keep the JSON contract unchanged for Alpine.

## What moved

| Before | After |
|--------|--------|
| ~180 lines in `public/api/inquiries.php` | `InquiryService::create()` |
| Inline SQL + category / follow-up | `InquiryRepository` insert helpers |
| `is_admin()` for new categories | `InquiryPolicy::canAddCategory()` |

## API contract (unchanged)

Success:

```json
{ "ok": true, "id": "SP-…", "inquiry": { … }, "followUpId": null }
```

Errors still use `{ "ok": false, "message": "…" }` with 400 / 401 / 500.

`ServiceResult::successFlat()` merges payload keys at the top level so create does not nest under `data`.

## Follow-on

- Stage / steps / attachments moved in **Phase 6** (`docs/PHASE6_INQUIRY_MUTATIONS.md`)
- Follow-up API outside create still in `public/api/followup.php`

## Verify

```bash
C:\xampp\php\php.exe tests\inquiry-layer-test.php
```
