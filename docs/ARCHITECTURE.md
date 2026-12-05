# Architecture

How the portal’s PHP pages, JSON APIs, shared helpers, frontend assets, and authentication fit together.

## High-level request flow

```text
Browser
  │
  ├─ GET login.php  → Alpine loginApp() → POST api/login.php → session + csrf
  │                      └─ redirect → index.php (Dashboard)
  │
  ├─ GET index.php | leave.php | messages.php | …
  │     $spPage = '…'
  │     includes/portal/render.php
  │       → boot.php (require_auth, data load, role gates)
  │       → head + nav + topbar
  │       → views/<page>.php
  │       → modals + icons + app-script.php (Alpine spApp)
  │     assets: app.css, dark-mode, mobile-polish, portal.css
  │     assets/js/fetch-session-guard.js (patches window.fetch)
  │     Alpine (CDN) + Flatpickr + DOMPurify + Chart.js
  │
  └─ fetch('api/….php') with X-CSRF-Token (spHeaders / window.__spCsrf)
        → api/*.php → includes/auth.php + db.php + functions.php
        → json_response([...])
```

## Portal pages (multi-page)

1. Each root entry sets `$spPage` and requires `includes/portal/render.php`.
2. `boot.php` runs `sp_session_start()` + `require_auth('login.php')` — unauthenticated users get **302** to login.
3. Page registry (`pages.php`) enforces `staff_only` / `admin_only` and maps to a view file under `views/` (HTTP denied).
4. Shared Alpine `spApp()` lives in `includes/portal/app-script.php` and is seeded with PHP (`inquiries`, CSRF, `$spPage`, …).
5. Sidebar uses real `<a href>` links; cross-page JS navigation uses `spGoPage(name, query)` from `assets/js/sp-core.js`.
6. Phase 2: each page declares `boot` + `modals` in `pages.php` — heavy inquiry graphs and modal packs load only when needed; Chart.js only on Reports.
7. Compatibility: `index.php?inq=ID` redirects to `inquiries.php?inq=ID`.

Session expiry on API calls: `assets/js/fetch-session-guard.js` wraps `fetch`; if an `api/` response is **401**, the browser navigates to `login.php?expired=1`.

## Login (`login.php`)

- Alpine `loginApp()` posts JSON to `api/login.php`.
- On success, sets location to `index.php`.
- Signup requests go to `api/signup.php` (pending approval flow).

## API layer (`api/`)

Conventions used across endpoints:

| Concern | Typical pattern |
|---------|-----------------|
| Bootstrap | `require_once` auth + db (+ functions when needed); `sp_session_start()` |
| Auth | `require_auth_json()` or `require_staff_json()` / role checks |
| CSRF | `require_csrf($body)` on mutating POSTs |
| Body | `get_json_body()` |
| Response | `json_response(['ok' => true/false, …], $status)` |

Example: `api/ping.php` is a light poll used by the portal to refresh badges and CSRF (`csrf` field in JSON). `api/inquiry.php` dispatches on `$b['action']` (`stage_update`, `add_step`, `load_history`, …).

## Shared helpers (`includes/`)

- **`auth.php`**: `current_user()`, `is_admin()`, `is_master_admin()`, `csrf_token()`, `require_csrf()`, session cookie flags via `sp_is_https()`.
- **`db.php`**: environment gate. For `SP_APP_ENV=local`, DB is hard-wired to `localhost` / `sp_work` / `root` / empty password and **ignores** `SP_DB_*`. UAT/production require all four `SP_DB_*` values.
- **`functions.php`**: domain logic shared by pages and APIs (inquiry loading, closed/complete rules, leave notice window, upload checks, notifications).
- **`portal/`**: multi-page shell (boot, nav, modals, Alpine script).

## Frontend ↔ backend contract

| Mechanism | Detail |
|-----------|--------|
| Session cookie | Set on login; required for portal pages and APIs |
| CSRF | `window.__spCsrf` from PHP or refreshed via login/ping JSON; sent as `X-CSRF-Token` |
| JSON APIs | `Content-Type: application/json` for most POSTs |
| Polling | `api/ping.php` drives refresh decisions in Alpine |
| Files | Upload through API helpers; download through `api/serve.php` when authenticated |
| Page nav | Root PHP entries + `spGoPage()` / sidebar hrefs |

Do not bypass CSRF in new mutating endpoints. Do not serve upload binaries as static public files.

## Roles (simplified)

| Role | Notes |
|------|--------|
| Master Admin | Full admin + utilities such as `demo-data.php` / `fix-today-due.php` via `require_utility_master_admin` |
| Admin | Staff admin (accounts, leave decisions, etc.) |
| Member | Staff member workflows |
| Client | Restricted; many staff APIs use `require_staff_json()`; team pages redirect to Dashboard |

Exact checks live in each API file, `pages.php` gates, and `is_admin()` / `is_master_admin()`.

## Companion / ops pages

`manage-user.php`, `reminder.php` (legacy), `admin/index.php`, and Master Admin utilities share the same auth/DB stack. Day-to-day UI is the multi-page portal (`index.php` Dashboard + sibling entries).
