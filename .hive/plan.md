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
| `bootstrap/app.php` | Complete rewrite to new fluent API (with expanded migration comment) |
| `config/app.php` | Remove `providers` and `aliases` arrays; remove two `use` imports |
| `config/sanctum.php` | Update `encrypt_cookies` and `verify_csrf_token` middleware references to framework classes |
| `phpunit.xml` | Update PHPUnit XSD schema URL |
| `tests/Feature/ExampleTest.php` | Add 404 error-path test |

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

Replace the entire file with the new Laravel 11+ fluent API format. Include an expanded migration comment that explains the structural change *and* how the new fluent API connects to the existing route files — so future developers can trace the data flow without consulting upgrade guides:

```php
<?php

// Migrated from Laravel 10 HTTP/Console Kernel pattern to the Laravel 11+
// fluent Application bootstrap API. The old app/Http/Kernel.php and
// app/Console/Kernel.php have been removed. Middleware, routing, and
// exception handling are now configured here via the fluent API.
//
// Route file integration:
//   - routes/web.php   → served under the 'web' middleware group (sessions, CSRF, cookies)
//   - routes/api.php   → served under the 'api' middleware group with '/api' prefix
//                        and automatic throttle:api rate limiting (60 req/min)
//   - routes/console.php → artisan command definitions (replaces Console Kernel scheduling)
//
// To customize middleware, add closures to withMiddleware().
// To customize exception rendering/reporting, add closures to withExceptions().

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

Run as a single batch shell command to reduce manual error and keep the operation atomic:

```bash
rm app/Http/Kernel.php \
   app/Console/Kernel.php \
   app/Providers/RouteServiceProvider.php \
   app/Providers/AuthServiceProvider.php \
   app/Providers/EventServiceProvider.php \
   app/Providers/BroadcastServiceProvider.php
```

**Design note:** A reusable artisan command (`php artisan upgrade:config`) was considered for automating configuration file edits (Steps 4–5) to reduce DRY violation risk on future upgrades. This was rejected for two reasons: (1) this is a one-time migration, not a recurring operation; (2) an artisan command requires implementing, testing, and then deleting, which is more complexity than the manual edits it replaces. The shell batch delete above is the right abstraction level for a one-time file removal task.

### Step 7a — Mark dead middleware files

The middleware files in `app/Http/Middleware/` are no longer registered by any Kernel (since the Kernel was deleted), making them dead code. To prevent future developer confusion — including the risk that someone inadvertently references these files in a custom route without realising they are unregistered stubs — add a comment at the top of each file (after `<?php`):

```php
// NOTE: This class is dead code left over from the Laravel 10 skeleton.
// It is no longer registered anywhere (the HTTP Kernel was removed in the L11 upgrade).
// Do NOT reference this class in custom routes or middleware configuration.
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
- Update `guzzlehttp/guzzle` if a compatible release is available (guzzle 7.x has maintained L12 compatibility; verify no conflict in output)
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

- `route:list` verifies routes are resolved correctly under the new `bootstrap/app.php`. Confirm `GET /`, `GET /api/user`, and `GET /up` are all present, and that the `throttle:api` middleware appears on `/api/user`.
- `artisan about` shows the Laravel version to confirm the upgrade succeeded (should show `v12.x`).

**Verify the `/up` health check body and headers:**
```bash
# Check response body — should return HTTP 200 with no sensitive data
curl -s http://127.0.0.1:8000/up

# Check response headers — confirm no sensitive information is leaked
curl -I http://127.0.0.1:8000/up
```

In the header output, verify:
- No `X-Powered-By` header exposing the PHP version (Laravel suppresses this by default, but confirm)
- No server-internal headers revealing environment details
- Response body is minimal (framework returns a simple 200 OK, no config or env vars)

The `/up` route is a new L11+ addition — in a production context with sensitive workloads, consider restricting it to internal networks only (e.g., via middleware or reverse-proxy IP allowlisting). For this skeleton it is safe to leave public.

**Run a basic boot-time benchmark** to confirm the new fluent API does not introduce request-handling regression:

> **Prerequisite**: Start the dev server first: `php artisan serve`

```bash
# Requires Apache Bench (brew install httpd on macOS, or apt install apache2-utils on Linux)
ab -n 100 -c 10 http://127.0.0.1:8000/
```

Review the `Requests per second` and `Time per request` figures. There is no hard threshold for this skeleton, but a dramatic regression (e.g., < 50 req/sec on a dev machine) warrants investigation. The L11+ fluent API has comparable boot overhead to the L10 Kernel pattern — any significant difference suggests a misconfiguration in `bootstrap/app.php`.

If `ab` is not available, skip this step for a development upgrade; it is most relevant before a production deployment.

### Step 11 — Manual error boundary inspection

Use `tinker` to trigger an intentional error and confirm the exception handler responds correctly without leaking internals:

```bash
php artisan tinker
# Inside tinker:
throw new \Exception('Test exception');
```

Verify that the exception is caught cleanly and reported to the log, then check the log file to confirm it was recorded:

```bash
tail -20 storage/logs/laravel.log
```

Confirm the log entry includes the exception class, message, and stack trace — and that the process did not silently swallow the error.

Then, with the dev server running (`php artisan serve`), request a non-existent route and confirm a proper 404 response is returned:
```bash
curl -s -o /dev/null -w "%{http_code}" http://127.0.0.1:8000/nonexistent-route
# Expected: 404
```

This verifies the `withExceptions()` handler in the new `bootstrap/app.php` is wired correctly: errors are logged, exceptions are handled gracefully, and non-existent routes return 404 (not 500 or a raw stack trace).

### Step 12 — Add error-path feature test

Before running the suite, add a 404 assertion to `tests/Feature/ExampleTest.php` to provide automated coverage of the error boundary verified manually in Step 11. This closes the gap identified in the Testing Strategy and ensures the `withExceptions()` handler is regression-tested:

```php
public function test_unknown_route_returns_404(): void
{
    $response = $this->get('/nonexistent-route-' . uniqid());
    $response->assertStatus(404);
}
```

Add this method to the existing `ExampleTest` class alongside the `test_the_application_returns_a_successful_response` method.

### Step 13 — Run the test suite

```bash
php artisan test --coverage
```

Or directly:
```bash
./vendor/bin/phpunit --coverage-text
```

Expected: All three test cases pass — the existing unit truth test, the existing feature HTTP 200 check, and the new 404 error-path test added in Step 12.

---

## Testing Strategy

### Existing tests (run as-is)
- **Unit test**: `tests/Unit/ExampleTest.php` — trivial `assertTrue(true)`, will pass
- **Feature test**: `tests/Feature/ExampleTest.php` — `GET /` must return 200
  - Exercises the full request lifecycle: new `bootstrap/app.php`, web routes, middleware pipeline, and view rendering
  - A pass confirms the new bootstrap structure is wired correctly

### New test (added in Step 12)
- **404 error-path test**: `tests/Feature/ExampleTest.php` — `GET /nonexistent-route-*` must return 404
  - Confirms `withExceptions()` is wired correctly in the new `bootstrap/app.php`
  - Ensures error paths are handled by the framework, not resulting in unhandled 500s
  - Provides automated regression coverage for the error boundary manually verified in Step 11

### Additional verification (manual, via artisan/curl)
- **Route registration**: `php artisan route:list` — confirms `/`, `/api/user`, and `/up` are registered, with `throttle:api` on `/api/user`
- **Health check body**: `curl /up` → 200, no sensitive data in response body
- **Health check headers**: `curl -I /up` → no `X-Powered-By`, no internal headers
- **Error paths**: `curl /nonexistent` → 404 (not 500); tinker exception → logged cleanly
- **Rate limiter**: Confirm `throttle:api` middleware presence via `route:list` output
- **Boot performance**: `ab -n 100 -c 10 /` → no dramatic regression from L10 baseline

### Test gap acknowledgment
The following scenarios are not covered by the tests added in this upgrade but are noted for future maintainability:
- Rate limiter boundary tests: mock requests exceeding 60/min threshold
- Health check test: assert `GET /up` returns 200 (currently covered manually only)
- Exception logging verification: assert specific error formats in log output

These are **not required for this upgrade** but should be added as the app grows beyond the skeleton.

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
| `guzzlehttp/guzzle` compatibility issue | Very low — guzzle 7.x maintains L12 support | Verify no conflict in `composer update` output; guzzle constraint stays at `^7.2` |
| `config/app.php` `providers` removal breaks something | Low — framework now reads from `bootstrap/providers.php` | Test with `php artisan about` after update |
| `app/Http/Middleware/` files referencing removed parent classes | Very low — all parent classes still exist in L11/12 | Run tests; classes are dead code and annotated in Step 7a |
| Dead middleware files accidentally referenced in a future custom route | Low — files are annotated with a prominent warning | Step 7a adds an explicit "Do NOT reference" comment to each dead file |
| Rate limiter missing after removing `RouteServiceProvider` | None — L11 `withRouting(api:)` auto-configures `api` rate limiter at 60 req/min | Verify with `php artisan route:list` (throttle:api shown on `/api/user`) |
| Rate limiter behaving unexpectedly under high load | Very low — 60 req/min is the framework default; not under production load in this skeleton | Benchmark in Step 10 catches obvious regression; rate limiter test noted as future gap |
| PHPUnit 10 → 11 test incompatibility | Very low — tests use basic assertions | Both test files use standard TestCase patterns, no deprecated APIs |
| `sanctum.php` middleware references pointing to deleted classes | Addressed in Step 5 | Update to framework classes |
| Stale route/view cache from L10 causing misleading failures | Low but easy to trigger | Step 9 clears all four caches explicitly |
| `/up` health check exposing sensitive data in body | Very low — framework implementation returns minimal response | Verify body and headers in Step 10 |
| `/up` health check leaking info via response headers | Very low — Laravel suppresses `X-Powered-By` by default | `curl -I /up` check added explicitly in Step 10 |
| Boot-time regression from fluent API overhead | Very low — fluent API is comparable to Kernel pattern | `ab` benchmark in Step 10 detects regression |
| Exception silently swallowed by new `withExceptions()` handler | Very low — framework wires handler correctly | Log check in Step 11 + new 404 test in Step 12 |
| Laravel 12 routing/validation behavioral changes affecting runtime | Very low — this is a stock skeleton with minimal routes | `route:list`, feature test, and new 404 test cover all routes |
| Dead middleware files confusing future developers | Low — files are harmless | Step 7a annotates each file with prominent warning |

---

## Rollback Plan

Since we're in a git worktree on branch `worktree/upgrade-to-latest`, rollback is straightforward. There are three levels depending on what went wrong:

**Level 1 — Discard all uncommitted changes (before `composer update`):**
```bash
git checkout -- .
git clean -fd
```

**Level 2 — Full rollback after `composer update` has run:**

`composer update` modifies `vendor/` and `composer.lock`. A plain `git checkout -- .` restores PHP source files but does NOT revert the vendor directory. To fully rollback after a `composer update`:

```bash
# Step 1: Restore the original composer.lock and composer.json from git
git checkout HEAD -- composer.lock composer.json

# Step 2: Reinstall from the original lock file (NOT composer update)
# This reverts vendor/ to the exact pre-upgrade L10 state
composer install
```

Both steps are required. Restoring `composer.lock` alone without running `composer install` leaves the vendor directory in its post-update state.

**Level 3 — Reset to base branch:**
```bash
git reset --hard origin/master
# Then reinstall vendor/ from the restored composer.lock
composer install
```

The main branch (`master`) is untouched throughout. No PR is created until the implementor confirms the upgrade works and all tests pass (including the new 404 test added in Step 12).
