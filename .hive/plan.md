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
| `bootstrap/app.php` | Complete rewrite to new fluent API |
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

**Note:** The `app/Http/Middleware/` files are kept. They extend framework classes that still exist in L11/12. They become mostly dead code (no longer registered by a Kernel), but keeping them avoids any risk of breaking things and they can be cleaned up later if desired.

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

Replace the entire file with the new Laravel 11+ fluent API format:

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

Remove:
- `app/Http/Kernel.php`
- `app/Console/Kernel.php`
- `app/Providers/RouteServiceProvider.php`
- `app/Providers/AuthServiceProvider.php`
- `app/Providers/EventServiceProvider.php`
- `app/Providers/BroadcastServiceProvider.php`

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

### Step 9 — Run artisan sanity checks

```bash
php artisan config:clear
php artisan route:list
php artisan about
```

`route:list` verifies that routes are resolved correctly under the new `bootstrap/app.php`.
`artisan about` shows the Laravel version to confirm the upgrade succeeded.

### Step 10 — Run the test suite

```bash
php artisan test
```

Or directly:
```bash
./vendor/bin/phpunit
```

Expected: Both `ExampleTest` cases pass (unit truth test + feature HTTP 200 check).

---

## Testing Strategy

- **Unit test**: `tests/Unit/ExampleTest.php` — trivial `assertTrue(true)`, will pass
- **Feature test**: `tests/Feature/ExampleTest.php` — `GET /` must return 200
  - This exercises the full request lifecycle: new `bootstrap/app.php`, web routes, middleware pipeline, and view rendering
  - A pass confirms the new bootstrap structure is wired correctly
- **Route verification**: `php artisan route:list` — confirms `/api/user` and `/` are registered correctly
- **Health check**: `GET /up` should return 200 (new in L11+)

---

## Risks and Edge Cases

| Risk | Likelihood | Mitigation |
|------|-----------|------------|
| Composer dependency conflict (some package not yet L12 compatible) | Low — only standard Laravel packages | Check `composer update` output carefully; fall back to `^11.0` if needed |
| `config/app.php` `providers` removal breaks something | Low — framework now reads from `bootstrap/providers.php` | Test with `php artisan about` after update |
| `app/Http/Middleware/` files referencing removed parent classes | Very low — all parent classes still exist in L11/12 | Run tests; classes are dead code anyway |
| Rate limiter missing after removing `RouteServiceProvider` | None — L11 `withRouting(api:)` auto-configures `api` rate limiter at 60 req/min | Verify with `php artisan route:list` |
| PHPUnit 10 → 11 test incompatibility | Very low — tests use basic assertions | Both test files use standard TestCase patterns, no deprecated APIs |
| `sanctum.php` middleware references pointing to deleted classes | Addressed in Step 5 | Update to framework classes |

---

## Rollback Plan

Since we're in a git worktree on branch `worktree/upgrade-to-latest`, rollback is trivial:

```bash
# Discard all changes to return to L10 state
git checkout -- .
git clean -fd
```

Or to reset to the base branch commit:
```bash
git reset --hard origin/10.x
```

The main branch (`10.x`) and `master` are untouched throughout. No PR is created until the implementor confirms the upgrade works and tests pass.
