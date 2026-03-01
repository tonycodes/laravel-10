# Plan: Upgrade Laravel 10 → Laravel 12

## Objective

Upgrade this standard Laravel 10 skeleton application to Laravel 12 (the current latest stable release). This involves updating Composer dependencies and migrating to the **Laravel 11/12 slim application structure** — replacing the old `Http/Kernel`, `Console/Kernel`, `Handler`, and individual service provider files with the new unified `bootstrap/app.php` fluent API. Because this is a skeleton app with zero custom business logic in any of the structural files, the full structural migration is safe and results in a proper Laravel 12 project.

---

## Files to Modify

| File | Change |
|------|--------|
| `composer.json` | Bump `laravel/framework` → `^12.0`, `laravel/sanctum` → `^4.0`, `laravel/tinker` → `^2.9`, `nunomaduro/collision` → `^8.1`, `phpunit/phpunit` → `^11.0`, `php` → `^8.2` |
| `bootstrap/app.php` | Full rewrite to new fluent `Application::configure()` API (with inline comments) |
| `config/app.php` | Remove `providers` and `aliases` arrays and their `use` imports (moved to framework + `bootstrap/providers.php`) |
| `config/sanctum.php` | Rename `verify_csrf_token` key → `validate_csrf_token`; update classes to framework defaults |
| `config/filesystems.php` | Update `local` disk root to `storage_path('app/private')` (Laravel 12 default change) |
| `app/Http/Middleware/RedirectIfAuthenticated.php` | Remove dependency on `RouteServiceProvider::HOME`; hardcode `/home` directly |
| `app/Providers/AppServiceProvider.php` | Add rate limiter from deleted `RouteServiceProvider` to `boot()` |
| `tests/TestCase.php` | Remove `CreatesApplication` trait usage; extend base directly |
| `phpunit.xml` | Update schema URL to phpunit 11 |

## Files to Create

| File | Purpose |
|------|---------|
| `bootstrap/providers.php` | New Laravel 11+ provider registration file (replaces providers list in `config/app.php`) |

## Files to Delete

| File | Reason |
|------|--------|
| `app/Http/Kernel.php` | Replaced by `bootstrap/app.php` `withMiddleware()` |
| `app/Console/Kernel.php` | Replaced by framework autodetection + `routes/console.php` |
| `app/Exceptions/Handler.php` | Replaced by `bootstrap/app.php` `withExceptions()` |
| `app/Providers/RouteServiceProvider.php` | Replaced by `bootstrap/app.php` `withRouting()` |
| `app/Providers/EventServiceProvider.php` | Events auto-discovered by framework |
| `app/Providers/AuthServiceProvider.php` | Policies auto-discovered by framework |
| `app/Providers/BroadcastServiceProvider.php` | Already commented out in `config/app.php`; remove the dead file |
| `app/Http/Middleware/EncryptCookies.php` | Empty subclass; framework handles this automatically |
| `app/Http/Middleware/PreventRequestsDuringMaintenance.php` | Empty subclass; handled automatically |
| `app/Http/Middleware/TrimStrings.php` | Empty subclass; handled automatically |
| `app/Http/Middleware/TrustHosts.php` | Empty subclass; handled automatically |
| `app/Http/Middleware/TrustProxies.php` | Empty subclass; handled automatically |
| `app/Http/Middleware/ValidateSignature.php` | Empty subclass; handled automatically |
| `app/Http/Middleware/VerifyCsrfToken.php` | Empty subclass; handled automatically |
| `tests/CreatesApplication.php` | No longer needed; base TestCase bootstraps itself |

---

## Implementation Steps

### Step 1 — Pre-flight: check for dependency conflicts

Before touching any code, run `composer why-not` for the key packages to surface conflicts proactively:

```bash
composer why-not laravel/framework "^12.0"
composer why-not phpunit/phpunit "^11.0"
composer why-not nunomaduro/collision "^8.1"
```

If any third-party package (e.g., `spatie/laravel-ignition`) blocks the upgrade, check its changelog for a compatible version and update the target constraint in Step 2 accordingly. Common packages to watch:

| Package | Compatible version for Laravel 12 |
|---------|-----------------------------------|
| `spatie/laravel-ignition` | `^2.4` (already in composer.json) |
| `laravel/sail` | `^1.29` (already in composer.json) |
| `fakerphp/faker` | `^1.9.1` (already in composer.json) |

### Step 2 — Update `composer.json`

Update the following version constraints:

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
    "laravel/sail": "^1.29",
    "mockery/mockery": "^1.6",
    "nunomaduro/collision": "^8.1",
    "phpunit/phpunit": "^11.0",
    "spatie/laravel-ignition": "^2.4"
}
```

### Step 3 — Rewrite `bootstrap/app.php`

Replace the entire file with the new Laravel 11/12 slim structure. Include inline comments so future developers understand what each section replaces:

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// Laravel 11+ unified application bootstrap.
// This single file replaces:
//   - app/Http/Kernel.php       (middleware registration)
//   - app/Console/Kernel.php    (schedule definition)
//   - app/Exceptions/Handler.php (exception rendering)
//   - app/Providers/RouteServiceProvider.php (route loading + rate limiting)
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up', // Built-in health check endpoint at GET /up
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Add custom global or route-group middleware here.
        // Framework defaults (CSRF, sessions, etc.) are applied automatically.
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Customise exception rendering or reporting here.
        // By default the framework handles all standard HTTP exceptions.
    })->create();
```

### Step 4 — Create `bootstrap/providers.php`

This is the new Laravel 11+ mechanism for registering application service providers (sorted alphabetically for maintainability):

```php
<?php

return [
    App\Providers\AppServiceProvider::class,
];
```

This replaces the `'providers'` array that was previously in `config/app.php`. Framework-bundled providers (cache, auth, events, etc.) are auto-registered by the framework itself — only app-level providers belong here.

### Step 5 — Move rate limiter to `AppServiceProvider`

**Before deleting `RouteServiceProvider.php`**, move its rate limiter logic into `AppServiceProvider::boot()`:

```php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

public function boot(): void
{
    // API rate limiter — previously defined in RouteServiceProvider::boot().
    // Must live here in Laravel 11+ since RouteServiceProvider is removed.
    RateLimiter::for('api', function (Request $request) {
        return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
    });
}
```

**This step must happen before Step 9 (file deletions)** to avoid a broken intermediate state.

### Step 6 — Update `config/app.php`

Remove the `providers` and `aliases` sections and their related `use` statements at the top. The file should keep only configuration values (name, env, debug, url, timezone, locale, etc.). Remove:

- `use Illuminate\Support\Facades\Facade;`
- `use Illuminate\Support\ServiceProvider;`
- The entire `'providers'` array
- The entire `'aliases'` array

In Laravel 11+, the framework's default providers are auto-registered, and app providers come from `bootstrap/providers.php`.

### Step 7 — Update `config/sanctum.php`

Change the `middleware` array at the bottom:

```php
// Before (Laravel 10 / Sanctum 3):
'middleware' => [
    'authenticate_session' => Laravel\Sanctum\Http\Middleware\AuthenticateSession::class,
    'encrypt_cookies' => App\Http\Middleware\EncryptCookies::class,
    'verify_csrf_token' => App\Http\Middleware\VerifyCsrfToken::class,
],

// After (Laravel 12 / Sanctum 4):
'middleware' => [
    'authenticate_session' => Laravel\Sanctum\Http\Middleware\AuthenticateSession::class,
    'encrypt_cookies' => Illuminate\Cookie\Middleware\EncryptCookies::class,
    'validate_csrf_token' => Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
],
```

Two changes: key `verify_csrf_token` → `validate_csrf_token`, and both classes now point directly to the framework classes (since the thin-wrapper app middleware will be deleted). **Failure to rename this key causes CSRF middleware to silently not load for Sanctum routes.**

### Step 8 — Update `config/filesystems.php`

Laravel 12 changed the default local disk root from `storage/app` to `storage/app/private`. Update the `local` disk definition:

```php
'local' => [
    'driver' => 'local',
    'root' => storage_path('app/private'),
    'serve' => true,
    'throw' => false,
],
```

Also create the new directory so writes don't fail immediately after upgrade:

```bash
mkdir -p storage/app/private
```

### Step 9 — Update `app/Http/Middleware/RedirectIfAuthenticated.php`

Remove the import of `RouteServiceProvider` and hardcode the redirect path:

```php
// Remove: use App\Providers\RouteServiceProvider;
// Change: return redirect(RouteServiceProvider::HOME);
// To:     return redirect('/home');
```

The `/home` constant value was `'/home'` in the deleted `RouteServiceProvider`. Hardcoding it directly is appropriate for this skeleton. If the app grows and this path needs to change in multiple places, extract it to `config/auth.php` under a custom `home` key.

### Step 10 — Delete deprecated structural files

Delete all files listed in the "Files to Delete" section above. These are all thin empty subclasses or framework-replaced classes with zero custom logic.

Verify before deleting that none of the files contain custom logic by checking for non-empty methods (beyond empty `register()`/`boot()` stubs). The codebase context confirms all are empty stubs.

### Step 11 — Update `tests/TestCase.php`

Remove the `CreatesApplication` trait:

```php
<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    //
}
```

And delete `tests/CreatesApplication.php` (no longer needed since Laravel 11+ base `TestCase` bootstraps the application itself).

### Step 12 — Update `phpunit.xml`

Update the PHPUnit schema URL to point to PHPUnit 11:

```xml
xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
```

(The URL itself doesn't change, but verify the file works with PHPUnit 11's format. The `<source>` element replaces the old `<coverage>` element — current `phpunit.xml` already uses `<source>` so this should be fine.)

### Step 13 — Run `composer update`

```bash
cd /Users/tony/docker-dev/projects/laravel-10-upgrade-laravel
composer update
```

This will install all new dependency versions. If conflicts surface (not caught by Step 1), resolve them by inspecting `composer why-not` output for the conflicting package.

### Step 14 — Clear caches and verify config loads

```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear

# Verify config/app.php parses cleanly without the removed providers/aliases arrays
php artisan config:show app

# Verify all routes loaded (exercises new bootstrap/app.php routing config)
php artisan route:list
```

### Step 15 — Run tests

```bash
./vendor/bin/phpunit
```

### Step 16 — Smoke test health and filesystem

```bash
# Start a local dev server
php artisan serve &

# Health endpoint (registered automatically by new bootstrap/app.php)
curl -s -o /dev/null -w "%{http_code}" http://localhost:8000/up
# Expected: 200

# Verify filesystem write works to new storage path
php artisan tinker --execute="Storage::disk('local')->put('test.txt', 'ok'); echo Storage::disk('local')->get('test.txt');"
# Expected: ok

# Stop the dev server
kill %1
```

---

## Testing Strategy

### Existing tests (must pass)

1. **PHPUnit suite** — `./vendor/bin/phpunit` runs both the Feature and Unit example tests.
   - `tests/Feature/ExampleTest.php` — `GET /` → HTTP 200 (confirms routing, bootstrapping, view rendering)
   - `tests/Unit/ExampleTest.php` — `assertTrue(true)` (sanity check)

2. **Artisan smoke test** — `php artisan route:list` verifies routes load without errors.

3. **Config loading** — `php artisan config:show app` verifies the stripped `config/app.php` parses correctly.

### Additional verification steps (happy path)

4. **Framework health endpoint** — `GET /up` returns 200 (registered by new `bootstrap/app.php`).

5. **Filesystem write** — `Storage::disk('local')->put(...)` writes to the new `storage/app/private` path successfully (Step 16 above).

6. **Rate limiter wiring** — `php artisan tinker --execute="dump(app(\Illuminate\Cache\RateLimiting\RateLimiter::class)->limiter('api'));"` — result must not be `null`, confirming the moved `RateLimiter::for('api', ...)` is registered.

### Error and boundary scenarios

7. **CSRF protection on POST routes** — Simulate a POST request without a CSRF token using Artisan tinker or `curl` against a running server on a web route. Expect a 419 (CSRF token mismatch) response, confirming the `validate_csrf_token` middleware is active:
   ```bash
   curl -s -o /dev/null -w "%{http_code}" -X POST http://localhost:8000/ -H "Accept: application/json"
   # Expected: 419
   ```

8. **API rate limiter boundary** — The `api` middleware group defines 60 req/min. Confirm the limiter is applied by checking response headers on an API request:
   ```bash
   curl -s -I http://localhost:8000/api/user -H "Accept: application/json" | grep -i x-ratelimit
   # Expected: X-RateLimit-Limit: 60
   ```

9. **Sanctum auth rejection** — Confirm that unauthenticated requests to `GET /api/user` return 401:
   ```bash
   curl -s -o /dev/null -w "%{http_code}" http://localhost:8000/api/user -H "Accept: application/json"
   # Expected: 401
   ```

10. **Exception rendering** — Confirm that accessing a non-existent route returns 404 (framework exception rendering is working):
    ```bash
    curl -s -o /dev/null -w "%{http_code}" http://localhost:8000/nonexistent -H "Accept: application/json"
    # Expected: 404
    ```

### Performance baseline (optional but recommended)

11. **Boot time check** — After upgrade, measure cold boot time to ensure no regression from the new bootstrap structure:
    ```bash
    time php artisan route:list > /dev/null
    ```
    A skeleton app should complete well under 1 second. Note the value for future reference.

---

## Risks and Edge Cases

| Risk | Mitigation |
|------|-----------|
| Rate limiter for `api` was defined in `RouteServiceProvider::boot()` | Move to `AppServiceProvider::boot()` in Step 5 **before** deleting the file in Step 10 |
| `RedirectIfAuthenticated` references `RouteServiceProvider::HOME` | Update to hardcode `/home` (Step 9 above) |
| `config/app.php` removal of `providers` array could break if other code references `config('app.providers')` | No code in this skeleton does this; safe to remove |
| Sanctum `verify_csrf_token` → `validate_csrf_token` key rename | Handled in Step 7; failure to update causes CSRF middleware to silently not load |
| Laravel 12 local filesystem disk root changed to `storage/app/private` | Handled in Step 8; `mkdir -p storage/app/private` ensures the directory exists |
| Dependency conflicts during `composer update` (e.g., `spatie/laravel-ignition`) | Run `composer why-not` in Step 1 before touching code; resolve per package changelog |
| PHPUnit 11 removes some deprecated assertions | No custom test assertions in this skeleton — no impact |
| Carbon 3 `diffIn*` methods now return floats | Not used in this skeleton — no impact |
| `HasUuids` trait now generates UUIDs v7 | Not used in this skeleton — no impact |
| Laravel 12 route precedence: first-registered wins (was last-registered) | Only one route per URI currently — no impact; note for future route additions |
| Missing `BroadcastServiceProvider` delete | File was silently excluded from plan — added to Files to Delete above |
| Existing `storage/app/` files inaccessible via `Storage::disk('local')` after disk root change | No files exist in this skeleton; verify via `ls storage/app/` before upgrading in any real app |
| CSRF validation for Sanctum-protected API routes | Tested explicitly in testing step 7; the key rename in `config/sanctum.php` is the only required change |

### Critical: Move Rate Limiter to AppServiceProvider (Step 5)

The `RouteServiceProvider` (being deleted) contains this logic in its `boot()` method:

```php
RateLimiter::for('api', function (Request $request) {
    return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
});
```

This **must** be moved into `AppServiceProvider::boot()` **before** the `RouteServiceProvider` file is deleted, otherwise the `api` middleware group will have no rate limit defined, causing a `RuntimeException` when any API route is accessed.

---

## Rollback Plan

Since we are in a git worktree on branch `worktree/upgrade-laravel`, rollback is trivial at any point during implementation:

```bash
git checkout -- .          # Revert all working tree changes
git clean -fd              # Remove any untracked new files (e.g., bootstrap/providers.php)
```

Or to completely abandon the branch:
```bash
cd ~
~/docker-dev/scripts/worktree.sh remove laravel-10 upgrade-laravel
```

All original files are preserved in git history on the base branch.

**Recommended**: Test the upgrade locally with `php artisan serve` and run the full test suite before creating a PR. The worktree isolation means the main project directory is entirely unaffected until the PR is merged.
