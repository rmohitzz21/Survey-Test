# Phase 3 — `public/` + `app/` skeleton

## Goal

Separate the **Apache web root** from **application code** so that even if `.htaccess` fails, PHP domain code under `app/` / `includes/` / `views/` is not directly downloadable as a long-term DocumentRoot layout.

## Layout (now)

```text
Survey-test/                    # Project root (prefer NOT DocumentRoot long-term)
├── public/                     # Web-facing entries, api/, assets/, admin/
├── app/
│   └── Bootstrap/              # paths.php + adapters (env/database/session/helpers)
│   └── Policies|Repositories|Services  # Phase 4 Inquiry slice (+ placeholders)
├── includes/                   # Legacy implementation (still used)
├── views/                      # Portal page markup (HTTP denied)
├── uploads/                    # Filesystem storage; HTTP denied; served via api/serve.php
├── storage/                    # Sessions + logs
└── .htaccess                   # Deny app/includes/views; rewrite → public/
```

## Local XAMPP

Existing URL still works:

`http://localhost/SurveyPacific/Survey_work_journey/Survey-test/`

Root `.htaccess` rewrites into `public/`.

**Recommended (later):** set the vhost `DocumentRoot` to `.../Survey-test/public` and drop the rewrite.

## Path constant

`app/Bootstrap/paths.php` defines:

- `SP_ROOT` — project root
- `SP_PUBLIC` — `public/`
- `SP_APP` — `app/`

All `public/api/*` load `_bootstrap.php` then `SP_ROOT . '/includes/...'`.
Upload paths use `SP_ROOT.'/uploads/...'` (not `public/uploads`).

## Not in Phase 3

- Composer PSR-4 domain rewrite
- Policies / Repositories / Services extraction
- Vite frontend build
- Numbered SQL migrations
