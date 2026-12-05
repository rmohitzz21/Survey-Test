# Phase 14 — Auth (login / signup / logout)

## Goal

Move credential exchange onto Controller → Service → Policy → Repository.

## Stack

| Layer | Class |
|-------|-------|
| Controller | `AuthController` |
| Service | `AuthService` |
| Policy | `AuthPolicy` (status gates for sign-in) |
| Repository | `AuthRepository` |

## Endpoints

| File | Behavior |
|------|----------|
| `public/api/login.php` | POST JSON → session + CSRF token (rate limit 5 fails / 5 min) |
| `public/api/signup.php` | POST JSON → pending Member + notify Master Admins |
| `public/api/logout.php` | Clear `last_seen_at` + destroy session → redirect `../login.php` |

Login/signup intentionally skip `JsonApiGate` CSRF (guest credential exchange, same as before).

## Still thin / special

`serve.php`, `ping.php` — file serving / heartbeat helpers.

## Verify

```bash
C:\xampp\php\php.exe tests\inquiry-layer-test.php
```
