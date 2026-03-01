# Codebase Context for Reviewer

## Project Overview

This is a **stock Laravel 10 skeleton** — the default `laravel/laravel` project template with no custom business logic, controllers, models, or database migrations added. The upgrade is therefore a structural upgrade only.

**Current version**: Laravel 10.10+
**Target version**: Laravel 12.x (latest stable, released Feb 2025)
**PHP available locally**: 8.4.12 (satisfies Laravel 12's `^8.2` requirement)
**Git branch**: `worktree/upgrade-to-latest` (isolated worktree, safe to modify)

---

## Project Structure

```
laravel-10-upgrade-to-latest/
├── app/
│   ├── Console/
│   │   └── Kernel.php          ← DELETE (L11 eliminated Console Kernel)
│   ├── Exceptions/
│   │   └── Handler.php         ← Keep (empty, $dontFlash is now a framework default)
│   ├── Http/
│   │   ├── Kernel.php          ← DELETE (L11 eliminated HTTP Kernel)
│   │   └── Middleware/
│   │       ├── Authenticate.php           Keep
│   │       ├── EncryptCookies.php         Keep (dead code, harmless)
│   │       ├── PreventRequestsDuringMaintenance.php  Keep (dead code)
│   │       ├── RedirectIfAuthenticated.php  Keep
│   │       ├── TrimStrings.php            Keep (dead code)
│   │       ├── TrustHosts.php             Keep (dead code)
│   │       ├── TrustProxies.php           Keep (dead code)
│   │       ├── ValidateSignature.php      Keep (dead code)
│   │       └── VerifyCsrfToken.php        Keep (dead code)
│   ├── Models/
│   │   └── User.php            ← Unchanged
│   └── Providers/
│       ├── AppServiceProvider.php        ← Keep (empty, will be the only provider)
│       ├── AuthServiceProvider.php       ← DELETE (empty, merged into framework)
│       ├── BroadcastServiceProvider.php  ← DELETE (auto-registered)
│       ├── EventServiceProvider.php      ← DELETE (no custom events)
│       └── RouteServiceProvider.php      ← DELETE (routing in bootstrap/app.php)
├── bootstrap/
│   ├── app.php              ← REWRITE (new fluent API)
│   ├── cache/               ← Unchanged
│   └── providers.php        ← CREATE NEW (provider registry for L11+)
├── config/
│   ├── app.php              ← MODIFY (remove providers/aliases arrays)
│   ├── sanctum.php          ← MODIFY (update middleware class references)
│   └── [10 other config files — unchanged]
├── routes/
│   ├── api.php              ← Unchanged (GET /user with auth:sanctum)
│   ├── channels.php         ← Unchanged
│   ├── console.php          ← Unchanged (inspire artisan command)
│   └── web.php              ← Unchanged (GET / returns welcome view)
├── tests/
│   ├── Feature/ExampleTest.php   ← Unchanged (GET / → 200)
│   └── Unit/ExampleTest.php      ← Unchanged (assertTrue(true))
├── composer.json            ← MODIFY (bump version constraints)
└── phpunit.xml              ← MODIFY (update PHPUnit XSD URL)
```

---

## Key Dependencies (Current → Target)

| Package | Current | Target |
|---------|---------|--------|
| `laravel/framework` | `^10.10` | `^12.0` |
| `laravel/sanctum` | `^3.3` | `^4.0` |
| `laravel/tinker` | `^2.8` | `^2.9` |
| `nunomaduro/collision` | `^7.0` | `^8.0` |
| `phpunit/phpunit` | `^10.1` | `^11.0` |
| `laravel/sail` | `^1.18` | `^1.26` |
| `spatie/laravel-ignition` | `^2.0` | `^2.4` |
| `php` | `^8.1` | `^8.2` |
| `guzzlehttp/guzzle` | `^7.2` | `^7.2` (unchanged) |
| `fakerphp/faker` | `^1.9.1` | `^1.9.1` (unchanged) |
| `laravel/pint` | `^1.0` | `^1.0` (unchanged) |
| `mockery/mockery` | `^1.4.4` | `^1.4.4` (unchanged) |

---

## Architecture: L10 vs L11+ Application Bootstrap

### Laravel 10 (old pattern)
```
bootstrap/app.php
  → binds App\Http\Kernel (middleware stack, route groups)
  → binds App\Console\Kernel (scheduling, command loading)
  → binds App\Exceptions\Handler (exception handling)

config/app.php
  → 'providers' array: lists all service providers including RouteServiceProvider
  → 'aliases' array: facade aliases

App\Http\Kernel
  → $middleware (global stack)
  → $middlewareGroups (web, api groups)
  → $middlewareAliases

App\Providers\RouteServiceProvider
  → Defines rate limiter named 'api'
  → Loads routes/api.php with 'api' middleware prefix
  → Loads routes/web.php with 'web' middleware
```

### Laravel 11+ (new pattern)
```
bootstrap/app.php (fluent API)
  → withRouting() — registers route files + middleware groups + rate limiter
  → withMiddleware() — configure middleware (replaces Kernel)
  → withExceptions() — configure exception handling (replaces Handler $dontFlash etc.)

bootstrap/providers.php
  → Simple array of provider classes (replaces config/app.php providers array)

config/app.php
  → No providers or aliases arrays

AppServiceProvider only
  → All custom bootstrapping in one place
```

---

## Current Service Provider Analysis

| Provider | Custom Content | Action |
|----------|---------------|--------|
| `AppServiceProvider` | Empty `register()` and `boot()` | **Keep** — becomes the sole app provider |
| `AuthServiceProvider` | Empty `$policies = []`, empty `boot()` | **Delete** — no policies to migrate |
| `EventServiceProvider` | Only `Registered → SendEmailVerificationNotification` (framework default), `shouldDiscoverEvents() → false` | **Delete** — this mapping is a framework default in L11 |
| `RouteServiceProvider` | API rate limiter (60/min by ID or IP), route loading for web/api | **Delete** — `withRouting()` in bootstrap/app.php handles both; rate limiter is built in |
| `BroadcastServiceProvider` | Commented out in config/app.php | **Delete** |

---

## Current Middleware Kernel Analysis

### Global Middleware (will be framework defaults in L11)
- `TrustProxies` — framework handles via `withMiddleware()->trustProxies()`
- `HandleCors` — framework handles automatically
- `PreventRequestsDuringMaintenance` — framework handles automatically
- `ValidatePostSize` — framework handles automatically
- `TrimStrings` — framework handles automatically
- `ConvertEmptyStringsToNull` — framework handles automatically

### Web Middleware Group (all become framework defaults)
- `EncryptCookies`, `AddQueuedCookiesToResponse`, `StartSession`, `ShareErrorsFromSession`, `VerifyCsrfToken`, `SubstituteBindings`

### API Middleware Group (all become framework defaults)
- `ThrottleRequests:api`, `SubstituteBindings`

**No custom middleware needs explicit migration** — all of the above are registered automatically by the L11 framework when using `withRouting()`.

---

## Test Coverage Situation

Minimal — stock skeleton tests only:

- `tests/Unit/ExampleTest.php`: `assertTrue(true)` — trivial sanity check
- `tests/Feature/ExampleTest.php`: `GET /` → asserts HTTP 200

The feature test exercises the full bootstrap chain and will catch any misconfiguration in the new `bootstrap/app.php`. If this test passes, the core upgrade is successful.

**No database tests** — DB is commented out in `phpunit.xml` (SQLite memory driver commented out, no DB needed for these tests).

**Known gaps** (not blocking for this upgrade, noted for future):
- No error-path tests (404/500 responses)
- No rate limiter boundary tests
- No explicit test for the new `/up` health check route

---

## Dead Middleware Files

The following files in `app/Http/Middleware/` will become dead code after the upgrade (no Kernel registers them):

- `EncryptCookies.php`
- `PreventRequestsDuringMaintenance.php`
- `TrimStrings.php`
- `TrustHosts.php`
- `TrustProxies.php`
- `ValidateSignature.php`
- `VerifyCsrfToken.php`

They are kept (not deleted) because their parent classes still exist in L11/12 and removing them poses zero benefit vs. low risk. Each will be annotated with a comment in the upgrade plan (Step 7a) to prevent future developer confusion.

`Authenticate.php` and `RedirectIfAuthenticated.php` are NOT dead code — they may be referenced by route middleware aliases defined in the framework.

---

## New `/up` Health Check Route

Laravel 11+ registers a `GET /up` route when `health: '/up'` is passed to `withRouting()`. This route:
- Returns HTTP 200 if the application boots successfully
- Returns no sensitive configuration or environment data
- Is publicly accessible by default (no auth middleware)

For this skeleton, exposing `/up` is acceptable. In a production context with sensitive workloads, consider restricting it to internal networks only (e.g., via middleware or Traefik IP allowlisting).

---

## Rollback Dependency Note

`composer update` modifies `vendor/` and `composer.lock`. A plain `git checkout -- .` restores PHP source files but does NOT revert the vendor directory. To fully rollback after a `composer update`, the original `composer.lock` must be restored from git and `composer install` run from it:

```bash
git checkout HEAD -- composer.lock composer.json
composer install
```

This is the complete rollback sequence for dependency changes.

---

## Sanctum Configuration Note

`config/sanctum.php` has a `middleware` section that references:
```php
'encrypt_cookies' => App\Http\Middleware\EncryptCookies::class,
'verify_csrf_token' => App\Http\Middleware\VerifyCsrfToken::class,
```

Since `app/Http/Middleware/EncryptCookies.php` and `VerifyCsrfToken.php` are being kept (not deleted), these references won't cause class-not-found errors. However, the plan updates them to the canonical framework classes as the L11 skeleton specifies. This is a correctness improvement, not strictly required for runtime success.

---

## Files Confirmed Unchanged

These config files have no L11/L12 breaking changes and require no modification:
- `config/auth.php`
- `config/broadcasting.php`
- `config/cache.php`
- `config/cors.php`
- `config/database.php`
- `config/filesystems.php`
- `config/hashing.php`
- `config/logging.php`
- `config/mail.php`
- `config/queue.php`
- `config/services.php`
- `config/session.php`
- `config/view.php`
- `routes/web.php`
- `routes/api.php`
- `routes/console.php`
- `routes/channels.php`
- All view files
- `app/Models/User.php`
- `app/Exceptions/Handler.php`
- All kept middleware files
