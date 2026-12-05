# Project structure

Annotated map of the **tracked** application. Prefer this over guessing from folder names alone.

## Directory tree (high level)

```text
Survey-test/
├── public/                # WEB ROOT (entries, api/, assets/, admin/)
│   ├── index.php          # Dashboard entry
│   ├── login.php
│   ├── *.php              # Other portal + ops entries
│   ├── api/
│   ├── assets/
│   └── admin/
├── app/
│   └── Bootstrap/         # paths.php + env/database/session adapters
│   └── Middleware|Policies|Repositories|Services|Controllers|Views/  # Phase 4+ placeholders
├── includes/              # Legacy PHP implementation (HTTP denied)
│   └── portal/            # Multi-page shell
├── views/                 # Portal page markup (HTTP denied)
├── uploads/               # Filesystem only; HTTP denied; download via api/serve.php
├── storage/               # Sessions + logs
├── frontend/              # Future Vite/Tailwind source (placeholder)
├── database/              # Future migrations (placeholder)
├── bin/                   # Future CLI (placeholder)
├── .htaccess              # Rewrite → public/; deny app/includes/views/…
├── db.sql
├── .env.example
├── tests/
└── docs/                  # See also docs/PHASE3_PUBLIC_APP.md
```

## Portal multi-page model

| Piece | Role |
|-------|------|
| Root `*.php` entries | Set `$spPage` then `require includes/portal/render.php` |
| `includes/portal/pages.php` | Registry: href, view, title, gates, **boot** + **modals** packs |
| `includes/portal/boot.php` | Auth + page-scoped data load (`inquiries` / follow-ups / client names) |
| `includes/portal/nav.php` | Sidebar with real `<a href>` links |
| `includes/portal/modals.php` | Loader for `includes/portal/modals/*` packs |
| `includes/portal/app-script.php` | Shared Alpine `spApp()` (seeds from boot) |
| `assets/js/sp-core.js` | `spHeaders` + `spGoPage` (static) |
| `views/<page>.php` | Markup for that page only (not web-served) |

`index.php` is **Dashboard only**. Deep links: `index.php?inq=…` redirects to `inquiries.php?inq=…`.

## Where to change common features

| I want to… | Start here |
|------------|------------|
| Change portal layout / shell | `includes/portal/` (`nav.php`, `head.php`, `modals.php`, …) |
| Change a page’s markup | `views/<name>.php` (e.g. `views/leave.php`) |
| Change Alpine / client logic | `includes/portal/app-script.php` |
| Change login UX | `login.php` |
| Change inquiry list/create API | `api/inquiries.php` |
| Change stage/steps/remarks/close | `api/inquiry.php` + helpers in `includes/functions.php` |
| Change leave rules | `api/leave.php` + leave helpers in `includes/functions.php` |
| Change auth / CSRF / session cookie | `includes/auth.php` |
| Change DB connection / env rules | `includes/db.php`, `includes/env.php`, `.env.example` |
| Change notifications content | `notify_user()` in `includes/functions.php` and call sites in APIs |
| Change reports page | `views/reports.php` (+ reports logic in `app-script.php`) |
| Change teams page | `views/teams.php`, `api/teams.php` |
| Add/adjust CLI tests | `tests/*.php`, `tests/*.js` |
| Add browser smoke coverage | `tests/browser/smoke.spec.js` |
| Master Admin demo/repair tools | `demo-data.php`, `fix-today-due.php` |

## `api/` endpoints (tracked)

| File | Typical role |
|------|----------------|
| `login.php` / `logout.php` / `signup.php` | Auth session |
| `ping.php` | Lightweight poll + CSRF refresh |
| `inquiries.php` / `inquiry.php` | Inquiry collection vs single-inquiry actions |
| `followup.php` | Follow-ups / reminders data |
| `leave.php` | Leave list / request / decide / cancel |
| `accounts.php` | Account admin (approve, roles, …) |
| `messages.php` / `announcements.php` / `notifications.php` | Comms |
| `holidays.php` | Calendar holidays |
| `teams.php` / `warnings.php` / `notes.php` / `resources.php` | Team tools |
| `categories.php` | Project categories |
| `upload.php` / `serve.php` | Upload validation / authenticated download |
| `admin-dashboard.php` | Admin live dashboard JSON |

## `includes/`

| File | Role |
|------|------|
| `auth.php` | Sessions, `require_auth` / `require_auth_json`, roles, CSRF, `json_response` |
| `db.php` | Loads env; `SP_APP_ENV=local` → fixed `localhost`/`sp_work`; else requires `SP_DB_*` |
| `env.php` | `.env` loading |
| `functions.php` | Domain helpers (inquiries, leave, slots, uploads, …) |
| `portal/*` | Multi-page portal shell |
| `.htaccess` | Deny web access |

## `views/`

HTTP-denied page bodies included by the portal renderer. Do not link to `/views/` from the browser.

## `admin/`

| Path | Role |
|------|------|
| `admin/index.php` | Master Admin–oriented inquiry tooling UI |
| `admin/.htaccess` | Directory rules |

## `tests/` and `tests/browser/`

- Root `tests/*.php` / `*.js` — CLI unit/smoke and `feature-integration-test.php` (needs local Apache + MySQL).
- `tests/browser/` — **isolated** Playwright package (own `package.json`); does not use a root React/Vite app (there is none).

## `docs/`

| File | Role |
|------|------|
| `stitch.md` | Design / Stitch prompt pack (reference only; not runtime) |
| `PROJECT_*.md`, `ARCHITECTURE.md`, … | Developer handover docs |

## Local-only files you may see

Working trees sometimes contain **uncommitted** migrate/bootstrap helpers (e.g. `update-live-db.php`, `includes/schema-update.php`, `live-db-*.sql`). Treat them as held ops artifacts: do not assume they are part of the published app contract, and do not commit them unless your team explicitly decides to.

`storage/index.monolith.bak.php` may exist as a pre-split backup of the old single-file portal (HTTP denied under `storage/`).
