# Plan: Upgrade Laravel 10 → Laravel 12

## Objective

Upgrade this standard Laravel 10 skeleton application to Laravel 12 (the current latest stable release). This involves updating Composer dependencies and migrating to the **Laravel 11/12 slim application structure** — replacing the old `Http/Kernel`, `Console/Kernel`, `Handler`, and individual service provider files with the new unified `bootstrap/app.php` fluent API. Because this is a skeleton app with zero custom business logic in any of the structural files, the full structural migration is safe and results in a proper Laravel 12 project.

---

## Files to Modify

| File | Change |
|------|--------|
| `composer.json` | Bump `laravel/framework` → `^12.0`, `laravel/sanctum` → `^4.0`, `laravel/tinker` → `^2.9`, `nunomaduro/collision` → `^8.1`, `phpunit/phpunit` → `^11.0`, `php` → `^8.2` |
| `bootstrap/app.php` | Full rewrite to new fluent `Application::configure()` API |
| `config/app.php` | Remove `providers` and `aliases` arrays and their `use` imports (moved to framework + `bootstrap/providers.php`) |
| `config/sanctum.php` | Rename `verify_csrf_token` key → `validate_csrf_token`; update classes to framework defaults |
| `config/filesystems.php` | Update `local` disk root to `storage_path('app/private')` (Laravel 12 default change) |
| `app/Http/Middleware/RedirectIfAuthenticated.php` | Remove dependency on `RouteServiceProvider::HOME`; hardcode `/home` directly |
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

### Step 1 — Update `composer.json`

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

### Step 2 — Rewrite `bootstrap/app.php`

Replace the entire file with the new Laravel 11/12 slim structure:

```php
<?php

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

This single file replaces the functionality that was previously spread across:
- `bootstrap/app.php` (bindings)
- `app/Http/Kernel.php` (middleware)
- `app/Console/Kernel.php` (scheduling)
- `app/Exceptions/Handler.php` (error handling)
- `app/Providers/RouteServiceProvider.php` (routing + rate limiting)

### Step 3 — Create `bootstrap/providers.php`

```php
<?php

return [
    App\Providers\AppServiceProvider::class,
];
```

This is the new Laravel 11+ mechanism for registering app service providers.

### Step 4 — Update `config/app.php`

Remove the `providers` and `aliases` sections and their related `use` statements at the top. The file should keep only the configuration values (name, env, debug, url, timezone, locale, etc.). Remove:

- `use Illuminate\Support\Facades\Facade;`
- `use Illuminate\Support\ServiceProvider;`
- The entire `'providers'` array
- The entire `'aliases'` array

In Laravel 11+, the framework's default providers are auto-registered, and app providers come from `bootstrap/providers.php`.

### Step 5 — Update `config/sanctum.php`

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

Two changes: key `verify_csrf_token` → `validate_csrf_token`, and both classes now point directly to the framework classes (since the thin-wrapper app middleware will be deleted).

### Step 6 — Update `config/filesystems.php`

Laravel 12 changed the default local disk root from `storage/app` to `storage/app/private`. Update the `local` disk definition:

```php
'local' => [
    'driver' => 'local',
    'root' => storage_path('app/private'),
    'serve' => true,
    'throw' => false,
],
```

### Step 7 — Update `app/Http/Middleware/RedirectIfAuthenticated.php`

Remove the import of `RouteServiceProvider` and hardcode the redirect path:

```php
// Remove: use App\Providers\RouteServiceProvider;
// Change: return redirect(RouteServiceProvider::HOME);
// To:     return redirect('/home');
```

### Step 8 — Delete deprecated structural files

Delete all files listed in the "Files to Delete" section above. These are all thin empty subclasses or framework-replaced classes with zero custom logic.

### Step 9 — Update `tests/TestCase.php`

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

### Step 10 — Update `phpunit.xml`

Update the PHPUnit schema URL to point to PHPUnit 11:

```xml
xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
```

(The URL itself doesn't change, but verify the file works with PHPUnit 11's format. The `<source>` element replaces the old `<coverage>` element — current `phpunit.xml` already uses `<source>` so this should be fine.)

### Step 11 — Run `composer update`

```bash
cd /Users/tony/docker-dev/projects/laravel-10-upgrade-laravel
composer update
```

This will install all new dependency versions. If conflicts arise (e.g., nested package requirements), resolve them by checking each package's compatibility matrix.

### Step 12 — Clear caches and run tests

```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
./vendor/bin/phpunit
```

---

## Testing Strategy

1. **PHPUnit tests** — Run `./vendor/bin/phpunit` to execute both the Feature and Unit example tests. The `ExampleTest` does a GET to `/` and expects HTTP 200, which will confirm routing, bootstrapping, and view rendering all work.

2. **Artisan smoke test** — Run `php artisan route:list` to verify routes load without errors (this exercises the new `bootstrap/app.php` routing config).

3. **Framework health endpoint** — The new `bootstrap/app.php` registers a `/up` health route by default. Verify it responds 200 with `php artisan serve` + `curl http://localhost:8000/up`.

4. **Config loading** — Run `php artisan config:show app` to verify `config/app.php` parses without the removed sections causing issues.

---

## Risks and Edge Cases

| Risk | Mitigation |
|------|-----------|
| Rate limiter for `api` was defined in `RouteServiceProvider::boot()` | Must move `RateLimiter::for('api', ...)` to `AppServiceProvider::boot()` — **don't forget this** |
| `RedirectIfAuthenticated` references `RouteServiceProvider::HOME` | Update to hardcode `/home` (Step 7 above) |
| `config/app.php` removal of `providers` array could break if other code references `config('app.providers')` | No code in this skeleton does this; safe to remove |
| Sanctum `verify_csrf_token` → `validate_csrf_token` key rename | Handled in Step 5; failure to update this will cause CSRF middleware to silently not load |
| Laravel 12 local filesystem disk root changed to `storage/app/private` | Handled in Step 6; if any existing files are in `storage/app/` directly they'd become inaccessible through `Storage::disk('local')` |
| PHPUnit 11 removes some deprecated assertions | No custom test assertions in this skeleton — no impact |
| Carbon 3 `diffIn*` methods now return floats | Not used in this skeleton — no impact |
| `HasUuids` trait now generates UUIDs v7 | Not used in this skeleton — no impact |
| Laravel 12 route precedence: first-registered wins (was last-registered) | Only one route per URI in this skeleton — no impact |

### Critical: Move Rate Limiter to AppServiceProvider

The `RouteServiceProvider` (being deleted) contains this logic in its `boot()` method:

```php
RateLimiter::for('api', function (Request $request) {
    return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
});
```

This **must** be moved into `AppServiceProvider::boot()` before the `RouteServiceProvider` file is deleted, otherwise the `api` middleware group will have no rate limit defined.

---

## Rollback Plan

Since we are in a git worktree on branch `worktree/upgrade-laravel`, rollback is trivial:

```bash
git checkout -- .          # Revert all working tree changes
git clean -fd              # Remove any untracked new files
```

Or to completely abandon the branch:
```bash
cd ~
~/docker-dev/scripts/worktree.sh remove laravel-10 upgrade-laravel
```

All original files are preserved in git history on the `10.x` base branch.
