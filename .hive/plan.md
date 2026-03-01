# Laravel 10 → 12 Upgrade Plan

## Objective

Upgrade the skeleton Laravel 10 application to Laravel 12 (latest stable). Laravel 12 was released February 2025 and requires PHP ^8.2. The local environment has PHP 8.4.12, so the PHP constraint is satisfied. The major structural changes happened in Laravel 11 (new slim application skeleton); Laravel 12 adds minor incremental changes on top.

This is a stock Laravel skeleton with no custom business logic — an ideal, low-risk upgrade target.

---

## Key Breaking Changes

### Laravel 10 → 11 (structural revolution)
1. **New `bootstrap/app.php`** — replaces the old kernel-binding pattern with a fluent API
2. **HTTP Kernel removed** — `app/Http/Kernel.php` is eliminated; middleware is configured in `bootstrap/app.php`
3. **Console Kernel removed** — `app/Console/Kernel.php` is eliminated; scheduling goes in `routes/console.php` or `bootstrap/app.php`
4. **Service providers consolidated** — `RouteServiceProvider`, `AuthServiceProvider`, `EventServiceProvider`, `BroadcastServiceProvider` are eliminated; routing goes in `bootstrap/app.php`, everything else in `AppServiceProvider`
5. **New `bootstrap/providers.php`** — providers are now listed here, not in `config/app.php`
6. **`config/app.php` slimmed** — removes `providers` and `aliases` arrays
7. **PHP minimum bumped** — `^8.1` → `^8.2`
8. **Dependency bumps** — Sanctum 3 → 4, Collision 7 → 8, PHPUnit 10 → 11

### Laravel 11 → 12 (incremental)
- Minor behavioral changes to routing, validation, and database query builder
- Updated minimum versions of some framework dependencies
- No further structural changes to the skeleton

---

## Files to Modify

| File | Change |
|------|--------|
| `composer.json` | Bump PHP constraint, framework version, and package versions |
| `bootstrap/app.php` | Complete rewrite to new fluent API (with migration comment) |
| `config/app.php` | Remove `providers` and `aliases` arrays; remove two `use` imports |
| `config/sanctum.php` | Update `encrypt_cookies` and `verify_csrf_token` middleware references to framework classes |
| `phpunit.xml` | Update PHPUnit XSD schema URL |

---

## Files to Create

| File | Purpose |
|------|---------|
| `bootstrap/providers.php` | New L11+ provider registry (replaces `providers` array in `config/app.php`) |

---

## Files to Delete

| File | Reason |
|------|--------|
| `app/Http/Kernel.php` | HTTP Kernel is eliminated in L11; middleware now in `bootstrap/app.php` |
| `app/Console/Kernel.php` | Console Kernel is eliminated in L11; scheduling now in `routes/console.php` |
| `app/Providers/RouteServiceProvider.php` | Route registration moved to `bootstrap/app.php` |
| `app/Providers/AuthServiceProvider.php` | Merged into `AppServiceProvider` (empty in this skeleton) |
| `app/Providers/EventServiceProvider.php` | Merged into `AppServiceProvider` (empty in this skeleton) |
| `app/Providers/BroadcastServiceProvider.php` | Auto-registered by framework; not needed in skeleton |

**Note on dead middleware files:** The `app/Http/Middleware/` files are kept. They extend framework classes that still exist in L11/12. They are now dead code (no Kernel registers them), but keeping them avoids risk. A comment will be added to the top of each file marking it as dead code from the L10 skeleton, so future developers understand the situation and can clean them up. See Step 7a.

---

## Implementation Steps

### Step 1 — Update `composer.json`

Change the following version constraints:

```json
"require": {
    "php": "^8.2",
    "guzzlehttp/guzzle": "^7.2",
    "laravel/framework": "^12.0",
    "laravel/sanctum": "^4.0",
    "laravel/tinker": "^2.9"
},
"require-dev": {
    "fakerphp/faker": "^1.9.1",
    "laravel/pint": "^1.0",
    "laravel/sail": "^1.26",
    "mockery/mockery": "^1.4.4",
    "nunomaduro/collision": "^8.0",
    "phpunit/phpunit": "^11.0",
    "spatie/laravel-ignition": "^2.4"
}
```

### Step 2 — Rewrite `bootstrap/app.php`

Replace the entire file with the new Laravel 11+ fluent API format. Include a migration comment at the top so future developers understand the structural change:

```php
<?php

// Migrated from Laravel 10 HTTP/Console Kernel pattern to the Laravel 11+
// fluent Application bootstrap API. The old app/Http/Kernel.php and
// app/Console/Kernel.php have been removed. Middleware, routing, and
// exception handling are now configured here via the fluent API.

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
```

Key notes:
- `withRouting()` automatically applies `web` and `api` middleware groups, the `api` prefix, and a built-in rate limiter (60 req/min by default)
- `health: '/up'` adds a new `/up` health check route (standard in L11+)
- The `$dontFlash` passwords (`current_password`, `password`, `password_confirmation`) are now framework defaults, no explicit config needed

### Step 3 — Create `bootstrap/providers.php`

```php
<?php

return [
    App\Providers\AppServiceProvider::class,
];
```

### Step 4 — Update `config/app.php`

Remove:
- `use Illuminate\Support\Facades\Facade;` (line 3)
- `use Illuminate\Support\ServiceProvider;` (line 4)
- The entire `'providers'` key and its value
- The entire `'aliases'` key and its value

Keep everything else. The resulting file will no longer manage provider/alias registration — those are handled by `bootstrap/providers.php` and framework auto-loading.

### Step 5 — Update `config/sanctum.php`

The `middleware` section currently references app-level classes that were only valid when the HTTP Kernel registered them. Update to the framework's built-in classes:

Change:
```php
'encrypt_cookies' => App\Http\Middleware\EncryptCookies::class,
'verify_csrf_token' => App\Http\Middleware\VerifyCsrfToken::class,
```

To:
```php
'encrypt_cookies' => Illuminate\Cookie\Middleware\EncryptCookies::class,
'verify_csrf_token' => Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
```

(The `authenticate_session` entry stays the same.)

### Step 6 — Update `phpunit.xml`

Update the XSD schema reference from PHPUnit 10 to PHPUnit 11 format:

Change:
```xml
xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
```

To:
```xml
xsi:noNamespaceSchemaLocation="https://schema.phpunit.de/11.0/phpunit.xsd"
```

### Step 7 — Delete deprecated files

Run as a single batch to reduce manual error:

```bash
rm app/Http/Kernel.php \
   app/Console/Kernel.php \
   app/Providers/RouteServiceProvider.php \
   app/Providers/AuthServiceProvider.php \
   app/Providers/EventServiceProvider.php \
   app/Providers/BroadcastServiceProvider.php
```

### Step 7a — Mark dead middleware files

The middleware files in `app/Http/Middleware/` are no longer registered by any Kernel (since the Kernel was deleted), making them dead code. To prevent future developer confusion, add a one-line comment at the top of each file (after `<?php`):

```php
// NOTE: This class is dead code left over from the Laravel 10 skeleton.
// It is no longer registered anywhere (the HTTP Kernel was removed in the L11 upgrade).
// Safe to delete once confirmed unused.
```

Files to annotate:
- `app/Http/Middleware/EncryptCookies.php`
- `app/Http/Middleware/PreventRequestsDuringMaintenance.php`
- `app/Http/Middleware/TrimStrings.php`
- `app/Http/Middleware/TrustHosts.php`
- `app/Http/Middleware/TrustProxies.php`
- `app/Http/Middleware/ValidateSignature.php`
- `app/Http/Middleware/VerifyCsrfToken.php`

(Skip `Authenticate.php` and `RedirectIfAuthenticated.php` — these may still be referenced by route middleware aliases.)

### Step 8 — Run `composer update`

```bash
cd /Users/tony/docker-dev/projects/laravel-10-upgrade-to-latest
composer update --with-all-dependencies
```

This will:
- Pull `laravel/framework ^12.x`
- Update Sanctum, Tinker, PHPUnit, Collision, Sail, Ignition
- Regenerate `composer.lock`
- Run `post-autoload-dump` scripts (package discovery)

**If a dependency conflict occurs** (some package not yet compatible with L12), fall back to `^11.0` for `laravel/framework` first, confirm everything works, then re-attempt `^12.0`.

### Step 9 — Clear all caches

```bash
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
```

All four caches must be cleared, not just config. Stale route or view caches from L10 can persist and cause misleading failures after the bootstrap rewrite.

### Step 10 — Run artisan sanity checks

```bash
php artisan route:list
php artisan about
```

- `route:list` verifies routes are resolved correctly under the new `bootstrap/app.php`. Confirm `GET /`, `GET /api/user`, and `GET /up` are all present.
- `artisan about` shows the Laravel version to confirm the upgrade succeeded (should show `v12.x`).

**Verify the `/up` health check is accessible but benign:**
```bash
curl -s http://127.0.0.1:8000/up
```
Confirm it returns HTTP 200 with no sensitive data exposed. The `/up` route is a new L11+ addition — ensure it is not inadvertently exposing environment or configuration details. In a production context, consider whether this endpoint should be restricted; for this skeleton it is safe to leave public.

### Step 11 — Manual error boundary inspection

Use `tinker` to trigger an intentional error and confirm the exception handler responds correctly without leaking internals:

```bash
php artisan tinker
# Inside tinker:
throw new \Exception('Test exception');
```

Then, with the dev server running (`php artisan serve`), request a non-existent route and confirm a proper 404 response (not a stack trace) is returned:
```bash
curl -s -o /dev/null -w "%{http_code}" http://127.0.0.1:8000/nonexistent-route
# Expected: 404
```

This verifies the `withExceptions()` handler in the new `bootstrap/app.php` is wired correctly and errors are handled gracefully.

### Step 12 — Run the test suite

```bash
php artisan test --coverage
```

Or directly:
```bash
./vendor/bin/phpunit --coverage-text
```

Expected: Both `ExampleTest` cases pass (unit truth test + feature HTTP 200 check).

---

## Testing Strategy

### Existing tests (run as-is)
- **Unit test**: `tests/Unit/ExampleTest.php` — trivial `assertTrue(true)`, will pass
- **Feature test**: `tests/Feature/ExampleTest.php` — `GET /` must return 200
  - Exercises the full request lifecycle: new `bootstrap/app.php`, web routes, middleware pipeline, and view rendering
  - A pass confirms the new bootstrap structure is wired correctly

### Additional verification (manual, via artisan/curl)
- **Route registration**: `php artisan route:list` — confirms `/`, `/api/user`, and `/up` are registered
- **Health check**: `curl /up` → 200, no sensitive data in response body
- **Error paths**: `curl /nonexistent` → 404 (not 500); tinker exception → handled cleanly
- **Rate limiter**: The API rate limiter (60 req/min) is auto-configured by `withRouting(api:)`. Confirm its presence in `route:list` output (throttle middleware shown on `/api/user`).

### Test gap acknowledgment
The stock skeleton has minimal test coverage by design. The existing two tests are sufficient to verify the upgrade is structurally correct. If this app were to grow, the following scenarios should be added before merging new features:
- Error path tests: assert 404/500 responses return the expected structure
- Rate limiter boundary tests: mock requests exceeding 60/min threshold
- Health check test: assert `GET /up` returns 200

These are **not required for this upgrade** but are noted for future maintainability.

### Static analysis (future recommendation)
Once the upgrade is complete, consider adding PHPStan (level 5+) or running Laravel Pint in strict mode to enforce PHP 8.2+ type safety features. This is not blocking for the upgrade but is the recommended next step for a production codebase built on Laravel 12.

```bash
# Not part of this upgrade — future recommendation only
composer require --dev phpstan/phpstan larastan/larastan
./vendor/bin/phpstan analyse
```

---

## Risks and Edge Cases

| Risk | Likelihood | Mitigation |
|------|-----------|------------|
| Composer dependency conflict (some package not yet L12 compatible) | Low — only standard Laravel packages | Check `composer update` output carefully; fall back to `^11.0` if needed |
| `config/app.php` `providers` removal breaks something | Low — framework now reads from `bootstrap/providers.php` | Test with `php artisan about` after update |
| `app/Http/Middleware/` files referencing removed parent classes | Very low — all parent classes still exist in L11/12 | Run tests; classes are dead code and annotated in Step 7a |
| Rate limiter missing after removing `RouteServiceProvider` | None — L11 `withRouting(api:)` auto-configures `api` rate limiter at 60 req/min | Verify with `php artisan route:list` |
| PHPUnit 10 → 11 test incompatibility | Very low — tests use basic assertions | Both test files use standard TestCase patterns, no deprecated APIs |
| `sanctum.php` middleware references pointing to deleted classes | Addressed in Step 5 | Update to framework classes |
| Stale route/view cache from L10 causing misleading failures | Low but easy to trigger | Step 9 clears all four caches explicitly |
| `/up` health check exposing sensitive data | Very low — framework implementation returns minimal response | Verify output in Step 10 |
| Dead middleware files confusing future developers | Low — files are harmless | Step 7a annotates each file clearly |
| Laravel 12 routing/validation behavioral changes affecting runtime | Very low — this is a stock skeleton with minimal routes | `route:list` and feature test cover the only routes |

---

## Rollback Plan

Since we're in a git worktree on branch `worktree/upgrade-to-latest`, rollback is straightforward. There are two levels depending on what went wrong:

**Level 1 — Discard all uncommitted changes:**
```bash
git checkout -- .
git clean -fd
```

**Level 2 — Composer dependency rollback:**

If `composer update` has already run and the old `composer.lock` was committed, restore dependencies from it:
```bash
# Restore the original composer.lock from git
git checkout HEAD -- composer.lock
# Reinstall from the original lock file (not composer update)
composer install
```

This ensures the vendor directory matches the pre-upgrade L10 state exactly. A plain `git checkout -- .` restores source files but does not revert the vendor directory — `composer install` from the original lock completes the rollback.

**Level 3 — Reset to base branch:**
```bash
git reset --hard origin/master
```

The main branch (`master`) is untouched throughout. No PR is created until the implementor confirms the upgrade works and tests pass.
