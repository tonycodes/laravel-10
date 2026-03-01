# Codebase Context: laravel-10 Project

## Project Overview

A **standard Laravel 10 skeleton application** — essentially the default `laravel/laravel` starter with no application-specific business logic added. The project has not been customized beyond what ships in the framework scaffold.

- **Laravel version**: 10.x (`laravel/framework: ^10.10`)
- **PHP runtime**: PHP 8.4 installed locally (minimum currently `^8.1`)
- **Git branch**: `worktree/upgrade-laravel`, based off `10.x`

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Framework | Laravel 10 → upgrading to 12 |
| Auth | Laravel Sanctum 3.3 (token-based API auth) |
| ORM | Eloquent (built into framework) |
| Frontend | Vite (via `package.json`), no SPA framework |
| Testing | PHPUnit 10.x |
| Dev tooling | Laravel Pint (formatter), Ignition (error pages), Sail (Docker), Tinker (REPL) |
| PHP HTTP client | Guzzle 7.x |

---

## Directory Structure

```
/
├── app/
│   ├── Console/Kernel.php            ← TO DELETE (empty schedule)
│   ├── Exceptions/Handler.php        ← TO DELETE (empty register())
│   ├── Http/
│   │   ├── Kernel.php                ← TO DELETE (standard middleware config)
│   │   └── Middleware/
│   │       ├── Authenticate.php      ← KEEP (custom redirectTo logic)
│   │       ├── EncryptCookies.php    ← TO DELETE (empty subclass)
│   │       ├── PreventRequest...php  ← TO DELETE (empty subclass)
│   │       ├── RedirectIfAuth...php  ← KEEP + UPDATE (uses RouteServiceProvider::HOME)
│   │       ├── TrimStrings.php       ← TO DELETE (empty subclass)
│   │       ├── TrustHosts.php        ← TO DELETE (empty subclass)
│   │       ├── TrustProxies.php      ← TO DELETE (empty subclass)
│   │       ├── ValidateSignature.php ← TO DELETE (empty subclass)
│   │       └── VerifyCsrfToken.php   ← TO DELETE (empty subclass)
│   ├── Models/User.php               ← KEEP as-is (no HasUuids, standard model)
│   └── Providers/
│       ├── AppServiceProvider.php    ← KEEP + UPDATE (add rate limiter from RouteServiceProvider)
│       ├── AuthServiceProvider.php   ← TO DELETE (empty policies array)
│       ├── BroadcastServiceProvider.php ← TO DELETE (already commented out in config/app.php; dead file)
│       ├── EventServiceProvider.php  ← TO DELETE (only default Registered event)
│       └── RouteServiceProvider.php  ← TO DELETE (routing + rate limiter → bootstrap/app.php)
├── bootstrap/
│   ├── app.php                       ← FULL REWRITE (new fluent API)
│   └── providers.php                 ← TO CREATE (new Laravel 11+ pattern)
├── config/
│   ├── app.php                       ← UPDATE (remove providers/aliases arrays)
│   ├── filesystems.php               ← UPDATE (local disk root path change)
│   ├── sanctum.php                   ← UPDATE (middleware key rename)
│   └── [other configs unchanged]
├── database/migrations/              ← UNCHANGED (4 standard migrations)
├── routes/
│   ├── web.php                       ← UNCHANGED (single GET '/')
│   ├── api.php                       ← UNCHANGED (GET /user with sanctum auth)
│   ├── console.php                   ← UNCHANGED (empty)
│   └── channels.php                  ← UNCHANGED
├── tests/
│   ├── TestCase.php                  ← UPDATE (remove CreatesApplication trait)
│   ├── CreatesApplication.php        ← TO DELETE (no longer needed)
│   ├── Feature/ExampleTest.php       ← UNCHANGED (GET / → 200)
│   └── Unit/ExampleTest.php          ← UNCHANGED (assertTrue(true))
├── composer.json                     ← UPDATE (version bumps)
└── phpunit.xml                       ← VERIFY (should work with PHPUnit 11)
```

---

## Key Patterns and Conventions

### Middleware (Laravel 10 old-style)

All middleware in `app/Http/Middleware/` are **thin empty subclasses** of framework middleware with no custom logic:
- `EncryptCookies extends Illuminate\Cookie\Middleware\EncryptCookies` — `$except = []`
- `VerifyCsrfToken extends Illuminate\Foundation\Http\Middleware\VerifyCsrfToken` — `$except = []`
- `TrustProxies extends Illuminate\Http\Middleware\TrustProxies` — standard config
- etc.

The two that have real logic (and must be kept):
- `Authenticate.php` — custom `redirectTo()` returning `route('login')`
- `RedirectIfAuthenticated.php` — redirects authenticated users, uses `RouteServiceProvider::HOME = '/home'`

### Service Providers

All providers are **effectively empty** or contain only framework defaults:
- `AppServiceProvider` — empty register/boot
- `AuthServiceProvider` — empty `$policies` array
- `EventServiceProvider` — only the default `Registered → SendEmailVerificationNotification` mapping
- `RouteServiceProvider` — the standard `api` rate limiter (60 req/min) + loads routes from files

The rate limiter in `RouteServiceProvider::boot()` must be moved to `AppServiceProvider::boot()` when `RouteServiceProvider` is deleted.

### Models

Single model: `App\Models\User`
- Uses `HasApiTokens` (Sanctum), `HasFactory`, `Notifiable`
- `$casts` array (not method) — compatible with Laravel 12
- No `HasUuids` — not affected by UUIDv7 change in Laravel 12
- Standard `$fillable` and `$hidden` arrays

### Tests

Two tests, both trivial:
- `tests/Feature/ExampleTest.php` — `GET /` returns HTTP 200
- `tests/Unit/ExampleTest.php` — `assertTrue(true)`

Test bootstrapping currently uses the `CreatesApplication` trait pattern which is deprecated in Laravel 11+. The new base `Illuminate\Foundation\Testing\TestCase` handles application bootstrapping internally.

### Database

4 standard migrations (no custom migrations):
1. `create_users_table`
2. `create_password_reset_tokens_table`
3. `create_failed_jobs_table`
4. `create_personal_access_tokens_table` (from Sanctum)

Tests have the `DB_CONNECTION` and `DB_DATABASE` env vars commented out in `phpunit.xml` — no database interaction in tests.

---

## Critical Dependency Interfaces

### RouteServiceProvider::HOME constant

Used in `app/Http/Middleware/RedirectIfAuthenticated.php`:
```php
return redirect(RouteServiceProvider::HOME);  // = '/home'
```

When `RouteServiceProvider.php` is deleted, this reference must be updated to a hardcoded string `'/home'`.

### Sanctum Middleware Config

`config/sanctum.php` references the old app middleware classes that will be deleted:
```php
'encrypt_cookies' => App\Http\Middleware\EncryptCookies::class,   // class being deleted
'verify_csrf_token' => App\Http\Middleware\VerifyCsrfToken::class, // class being deleted + key renamed
```

Must update to framework classes + new key name.

---

## Current Test Coverage

- **Coverage**: Minimal — 2 trivial tests
- **DB interactions**: None (SQLite in-memory lines are commented out in phpunit.xml)
- **Authentication**: Not tested
- **API routes**: Not tested
- **CSRF protection**: Not tested
- **Rate limiting**: Not tested
- **Filesystem storage**: Not tested
- PHPUnit configured to use `array` for cache, session; `sync` for queue

The existing tests will pass as long as:
1. The app bootstraps without errors
2. `GET /` returns HTTP 200 (the welcome view renders)

The upgrade plan adds additional manual smoke tests (curl/tinker) covering:
- `GET /up` health endpoint (200)
- `POST /` without CSRF token (419)
- `GET /api/user` unauthenticated (401)
- `GET /nonexistent` (404)
- `Storage::disk('local')->put()` write to new `storage/app/private`
- Rate limiter header presence on API requests

---

## Filesystem State

- `storage/app/` directory exists but is empty (no uploaded files)
- `storage/app/private/` does **not** exist yet — must be created (`mkdir -p`) as part of the upgrade (Step 8)
- After upgrade, `Storage::disk('local')` root changes from `storage/app` to `storage/app/private`

## Environment

- PHP 8.4.12 available locally (satisfies Laravel 12's PHP ^8.2 requirement)
- Composer available at `/Users/tony/Library/Application Support/Herd/bin/composer`
- No `.env` file checked in (only `.env.example`)
- Tests run without a database (using array drivers)
- Local development uses `php artisan serve` (not Docker) for smoke testing
