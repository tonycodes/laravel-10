# Codebase Context: Laravel 10 Request Logging

## Project Overview
- **Framework**: Laravel 10.10+
- **PHP Version**: 8.1+
- **Type**: Standard Laravel skeleton application
- **Package Manager**: Composer (for PHP), npm (for frontend assets)
- **Project Structure**: Classic Laravel app layout with clear separation of concerns

## Tech Stack
- **Backend**: Laravel 10 with Laravel Sanctum for API authentication
- **Frontend**: Blade templates + Node.js/npm for asset building
- **Database**: Database connection configured but not specified in composer.json
- **Development Tools**: Laravel Tinker, Laravel Sail (Docker), Pint (linter), PHPUnit (testing)

## Project Structure

```
project-root/
├── app/
│   ├── Http/
│   │   ├── Controllers/          # API/Web controllers
│   │   ├── Middleware/           # HTTP middleware (11 files)
│   │   └── Kernel.php            # Middleware registration
│   ├── Models/                   # Eloquent models
│   └── ... (other app directories)
├── bootstrap/                    # Bootstrap files
├── config/                       # Configuration files
├── database/                     # Migrations and seeders
├── routes/
│   ├── web.php                   # Web routes (currently one GET / route)
│   ├── api.php                   # API routes
│   └── ...
├── storage/
│   ├── app/                      # User-generated files
│   ├── framework/                # Framework cache/views
│   └── logs/                     # Application logs (destination for requests.log)
├── resources/
│   ├── views/                    # Blade templates
│   └── css/                      # Stylesheets
├── tests/                        # PHPUnit tests
├── public/                       # Web root
├── composer.json                 # PHP dependencies
└── vite.config.js                # Vite build config for assets
```

## HTTP Middleware Architecture

### Registration in `app/Http/Kernel.php`

The application uses three categories of middleware:

1. **Global Middleware** (`$middleware` array):
   - Runs on **every** request
   - Currently: TrustProxies, HandleCors, PreventRequestsDuringMaintenance, ValidatePostSize, TrimStrings, ConvertEmptyStringsToNull
   - **New middleware should be added here** to log all requests

2. **Route Middleware Groups** (`$middlewareGroups`):
   - `'web'`: For web routes (EncryptCookies, Session, CSRF, etc.)
   - `'api'`: For API routes (Throttle, SubstituteBindings)

3. **Middleware Aliases** (`$middlewareAliases`):
   - Shorthand names for middleware (auth, guest, throttle, etc.)

### Existing Middleware Patterns

**Pattern 1: Extending Framework Classes**
```php
class TrimStrings extends Middleware // Extends Illuminate\Foundation\Http\Middleware\TrimStrings
```

**Pattern 2: Standalone Implementation**
```php
class TrustProxies extends Middleware // Extends Illuminate\Http\Middleware\TrustProxies
```

All middleware in this project:
- Use PSR-4 namespace: `App\Http\Middleware`
- Contain proper DocBlocks
- Follow Laravel conventions
- Implement a `handle()` method or extend framework classes

## Key Files Referenced

### 1. `app/Http/Kernel.php`
- Central registration point for all middleware
- Defines execution order (important for middleware to log before other processing)
- **Change needed**: Add new middleware to `$middleware` array

### 2. `app/Http/Middleware/` (11 existing files)
- Authenticate.php
- EncryptCookies.php
- PreventRequestsDuringMaintenance.php
- RedirectIfAuthenticated.php
- TrimStrings.php
- TrustHosts.php
- TrustProxies.php
- ValidateSignature.php
- VerifyCsrfToken.php

All follow standard Laravel patterns for reference implementation.

### 3. `storage/logs/` Directory
- Exists and is ready for logs
- Default Laravel logging destination
- Path accessed via `storage_path('logs/requests.log')`

## Routes
- **Web routes**: `routes/web.php` - Currently has single GET / route
- **API routes**: `routes/api.php` - API endpoint definitions
- **Channel routes**: `routes/channels.php` - Broadcasting definitions
- **Console routes**: `routes/console.php` - Artisan commands

## Testing Setup

### Test Framework
- PHPUnit 10.1+ installed
- Test directory structure: `tests/`
- Config: `phpunit.xml`

### Existing Test Infrastructure
- Mockery for mocking
- Faker for generating test data
- Laravel provides test helpers and traits

## Middleware Execution Flow

```
Request arrives
    ↓
Global middleware ($middleware) — runs first
    ↓
Route-specific middleware groups ($middlewareGroups)
    ↓
Route middleware aliases ($middlewareAliases)
    ↓
Controller/Handler
    ↓
Response generated
    ↓
Middleware returns response (reverse order)
    ↓
Response sent to client
```

**Important**: The logging middleware should run in the global middleware stack (as early as possible) to capture all requests before other middleware runs.

## File Handling in Laravel

### Storage Paths
- `storage_path($path)`: Resolves to `storage/` directory
- `storage_path('logs/requests.log')`: Full path to log file

### File Operations
**Option 1: Using Laravel Storage Facade**
```php
use Illuminate\Support\Facades\Storage;
Storage::disk('local')->append('logs/requests.log', $line);
```

**Option 2: Using File Operations**
```php
use Illuminate\Support\Facades\File;
File::append(storage_path('logs/requests.log'), $line);
```

**Option 3: Native PHP**
```php
file_put_contents(storage_path('logs/requests.log'), $line . PHP_EOL, FILE_APPEND);
```

## Request/Response Objects

### Laravel Request Object
- Available in middleware: `Illuminate\Http\Request` (passed as `$request`)
- Key methods:
  - `$request->getMethod()` → HTTP method (GET, POST, etc.)
  - `$request->getRequestUri()` → Full URI with query string
  - `$request->path()` → Path without query string
  - `$request->ip()` → Client IP
  - `$request->header('User-Agent')` → Headers

### Laravel Response Object
- Returned from `$next($request)`
- Key methods:
  - `$response->getStatusCode()` → HTTP status code
  - `$response->header('X-Custom')` → Get header

## Timestamps in Laravel

### Carbon Date/Time
```php
use Carbon\Carbon;
now()                                    // Current time as Carbon instance
now()->toIso8601String()                 // ISO8601 format: "2026-03-01T20:15:45.123456Z"
now()->format('Y-m-d H:i:s')             // Custom format
\Carbon\Carbon::now()->timestamp         // Unix timestamp
```

## Logging Best Practices (Laravel)

### Default Laravel Logging
- Configured in `config/logging.php`
- Can use `Log` facade for structured logging
- Default channels: single, daily, etc.

### For This Task
- Simple file append is appropriate for request logging
- Could use `Log` facade if structured logging preferred
- Direct file operations are acceptable and faster for simple text logs

## Code Style & Conventions

### PSR Standards
- PSR-4 autoloading (namespace conventions)
- PSR-12 code style (followed by Laravel Pint)

### Laravel Conventions
- DocBlocks for classes and methods
- Type hints for parameters and return types
- Comments for non-obvious logic
- Clear variable naming

### Example from Existing Code
```php
<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies;

    // ...
}
```

## Environment Configuration

### .env File (Not to be modified)
- Contains environment variables
- Location: `.env` at project root
- Example: `.env.example` provided
- Sensitive data stored here (DB credentials, API keys, etc.)

### Configuration Files
- Located in `config/` directory
- Read during bootstrap
- Referenced via `config()` helper

## Dependencies to be Aware Of

### Core Laravel
- `laravel/framework` (^10.10)
- `laravel/sanctum` (^3.3) - API authentication
- `guzzlehttp/guzzle` (^7.2) - HTTP client

### Development
- `phpunit/phpunit` - Testing
- `mockery/mockery` - Mocking
- `laravel/pint` - Code formatting

**Note**: Request logging middleware needs no new dependencies; all required classes are in core Laravel.

## Important Notes for Implementation

1. **No Database Required**: This is file-based logging, no DB changes needed
2. **No Configuration Required**: Middleware works out of the box once registered
3. **Performance**: File I/O is synchronous and acceptable for request logging
4. **Scalability**: For very high traffic, consider async logging or log rotation (future task)
5. **Security**: Log files may contain sensitive URIs; document appropriately
6. **Git Tracking**: Log file itself (`storage/logs/requests.log`) is in `.gitignore`

## Common Laravel Commands (for reference)
```bash
# Generate middleware
php artisan make:middleware LogRequests

# Run tests
php artisan test

# Tinker (interactive shell)
php artisan tinker

# Run server locally
php artisan serve
```

The `make:middleware` command can be used to scaffold, but for this plan we're implementing directly to understand the structure.
