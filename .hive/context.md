# Codebase Context: Laravel 10 Health Check Implementation

## Project Overview
- **Framework:** Laravel 10.10+
- **Language:** PHP 8.1+
- **Architecture:** Standard Laravel monolithic application
- **Routing:** RESTful API with separate web and API route files
- **Authentication:** Laravel Sanctum (optional, not required for health endpoint)

## Project Structure

```
laravel-10-add-health-check/
├── app/
│   ├── Http/
│   │   ├── Controllers/        # Application controllers
│   │   │   └── Controller.php  # Base controller class
│   │   ├── Kernel.php          # HTTP kernel with middleware configuration
│   │   └── Middleware/         # Request middleware
│   ├── Models/
│   ├── Providers/              # Service providers
│   └── Exceptions/
├── routes/
│   ├── api.php                 # API routes (prefix: /api)
│   ├── web.php                 # Web routes
│   ├── console.php
│   └── channels.php
├── tests/
│   ├── Feature/                # Feature/integration tests
│   │   └── ExampleTest.php
│   ├── Unit/                   # Unit tests
│   │   └── ExampleTest.php
│   ├── TestCase.php            # Base test class
│   └── CreatesApplication.php
├── config/                     # Configuration files
├── database/                   # Migrations and seeders
├── bootstrap/
│   └── app.php                 # Application bootstrap
├── composer.json
├── phpunit.xml                 # PHPUnit configuration
└── .env                        # Environment variables
```

## Relevant Code Patterns

### 1. Controller Pattern
**File:** `app/Http/Controllers/Controller.php`

```php
<?php
namespace App\Http\Controllers;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController {
    use AuthorizesRequests, ValidatesRequests;
}
```

**Pattern:** All controllers extend `Controller` base class which extends Laravel's `BaseController`.

### 2. Route Registration Pattern
**File:** `routes/api.php`

```php
<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Routes in 'api' middleware group (rate limited, no auth required)
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
```

**Pattern:**
- Routes are registered using `Route` facade
- Routes can use middleware groups (e.g., `'auth:sanctum'`)
- Routes without groups execute without middleware
- API routes are prefixed with `/api` automatically

### 3. Testing Pattern
**File:** `tests/Feature/ExampleTest.php`

```php
<?php
namespace Tests\Feature;
use Tests\TestCase;

class ExampleTest extends TestCase {
    public function test_the_application_returns_a_successful_response(): void {
        $response = $this->get('/');
        $response->assertStatus(200);
    }
}
```

**Pattern:**
- Feature tests extend `TestCase` (which extends Laravel's test framework)
- Use `$this->get()`, `$this->post()` for HTTP requests
- Use `$response->assert*()` methods for assertions
- Test method names follow `test_*` convention
- Return type `void` on test methods

**Helper methods available:**
- `$this->get(url)` - Make GET request
- `$this->getJson(url)` - Make GET request expecting JSON
- `$response->assertStatus(code)` - Assert HTTP status code
- `$response->assertJson(array)` - Assert JSON response contains values
- `$response->assertJsonStructure(array)` - Assert JSON has specific keys

### 4. HTTP Kernel Configuration
**File:** `app/Http/Kernel.php`

**Middleware groups:**
- `web` - Session, CSRF, cookie encryption (for web routes)
- `api` - Rate limiting (`throttle:api`), route substitution (for API routes)

**Key middleware:**
- `throttle:api` - Rate limiting middleware
- `auth:sanctum` - Optional authentication
- No middleware applied to routes outside explicit groups

## Dependencies
- **Laravel Framework** ^10.10 - Web framework
- **Laravel Sanctum** ^3.3 - API token authentication
- **Guzzle HTTP** ^7.2 - HTTP client (not needed for health check)
- **PHPUnit** ^10.1 - Testing framework

## Convention Summary

| Aspect | Convention |
|--------|-----------|
| Controllers | Extend `App\Http\Controllers\Controller` |
| Routes | Use `Route` facade in `routes/*.php` files |
| Responses | Return arrays/objects (JSON encoded automatically) |
| Tests | Place in `tests/Feature/` for integration tests |
| Namespaces | Follow PSR-4: `App\Http\Controllers\*`, `Tests\Feature\*` |
| Methods | Test methods named `test_*` (snake_case) |

## Testing Infrastructure

### PHPUnit Configuration
**File:** `phpunit.xml`
- Configured for Laravel
- Uses `tests/` directory
- Support for feature and unit tests
- Environment configured for testing

### Running Tests
```bash
# Run all tests
./vendor/bin/phpunit

# Run specific file
./vendor/bin/phpunit tests/Feature/HealthCheckTest.php

# Run with verbose output
./vendor/bin/phpunit -v
```

### Test Base Classes
- `Tests\TestCase` - Base class with Laravel testing utilities
- Provides HTTP request helpers
- Provides assertion methods
- Auto-boots Laravel application

## Current Test Coverage

**Existing tests:**
- `tests/Feature/ExampleTest.php` - Tests GET `/` returns 200
- `tests/Unit/ExampleTest.php` - Placeholder unit test

**Coverage status:** Minimal existing coverage, health check test will be new addition.

## Key Considerations for Health Check Implementation

1. **No Authentication Required** - Health checks must be accessible without auth tokens
2. **Fast Response** - Should not hit database or perform heavy operations
3. **Standard Format** - Response should be consistent JSON with predictable structure
4. **Timestamp Format** - Should use ISO 8601 format for consistency
5. **Available Methods** - Laravel's `now()` function and Carbon library for timestamp generation
6. **Route Placement** - Register directly with `Route::get()` without middleware groups
7. **Response Method** - Return array from controller; Laravel automatically converts to JSON in API context

## Standard Response Format

In Laravel API context:
```php
// In controller method
return [
    'status' => 'ok',
    'timestamp' => now()->toIso8601String()
];

// Automatically becomes JSON response:
// Content-Type: application/json
// HTTP 200 OK
// {
//   "status": "ok",
//   "timestamp": "2026-03-01T18:30:45Z"
// }
```

## File Naming Conventions
- Controllers: `PascalCase` + `Controller` suffix (e.g., `HealthCheckController.php`)
- Tests: `PascalCase` + `Test` suffix (e.g., `HealthCheckTest.php`)
- Routes: Lowercase (e.g., `/health`)

## Git Information
- **Current branch:** `worktree/add-health-check`
- **Base branch:** `10.x`
- **Project:** Laravel 10

---

## Summary
This is a standard Laravel 10 application using:
- Conventional routing (separate API and web routes)
- Controller-based architecture
- PHPUnit for testing
- Laravel Sanctum for optional auth

The health check endpoint will be a simple, unauthenticated API route that returns status and timestamp JSON. Implementation follows Laravel conventions with a dedicated controller and feature tests.

