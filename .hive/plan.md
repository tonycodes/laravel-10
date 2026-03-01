# Implementation Plan: Add Request Logging Middleware

## Objective
Create a Laravel middleware that logs all incoming HTTP requests to `storage/logs/requests.log` with the following details:
- **Timestamp**: When the request was received
- **HTTP Method**: GET, POST, PUT, DELETE, PATCH, etc.
- **URI**: The request path
- **Response Status Code**: The HTTP response status (200, 404, 500, etc.)

The middleware will run globally on every request to the application.

## Files to Modify

### 1. `app/Http/Kernel.php`
**Change**: Add the new `LogRequests` middleware to the global `$middleware` array.

**Location**: Line 16-24 (the `$middleware` protected array)

**Current state**: Array contains 6 middleware items
- TrustProxies
- HandleCors
- PreventRequestsDuringMaintenance
- ValidatePostSize
- TrimStrings
- ConvertEmptyStringsToNull

**Required change**: Insert `\App\Http\Middleware\LogRequests::class,` at the beginning of the `$middleware` array (so it logs before other middleware executes).

## Files to Create

### 1. `app/Http/Middleware/LogRequests.php`
A new middleware class that:
- Implements the standard Laravel middleware pattern with a `handle()` method
- Accepts the request and a callable `$next` closure
- Records timestamp, method, URI **before** calling next middleware
- Captures the response after the request is processed
- Appends log line to `storage/logs/requests.log`
- Returns the response

**Structure**:
```
Namespace: App\Http\Middleware
Class: LogRequests
Extends: None (standalone, implements closure middleware pattern)
Methods:
  - __construct()
  - handle(Request $request, callable $next): mixed
```

**Log format** (one entry per line):
```
[YYYY-MM-DDTHH:MM:SSZ] METHOD /URI STATUS_CODE
```

Example:
```
[2026-03-01T20:15:45Z] GET / 200
[2026-03-01T20:15:46Z] POST /api/users 201
[2026-03-01T20:15:47Z] GET /nonexistent 404
```

## Implementation Steps

### Step 1: Create LogRequests Middleware
- Create file `app/Http/Middleware/LogRequests.php`
- Implement middleware class with:
  - Proper namespace declaration
  - Import statements (Request facade, Illuminate\Http\Request)
  - `handle()` method that:
    - Gets current timestamp using `now()->toIso8601String()`
    - Gets HTTP method from `$request->getMethod()`
    - Gets URI from `$request->getRequestUri()`
    - Calls `$next($request)` to process the request and get response
    - Gets status code from `$response->getStatusCode()`
    - Constructs log line: `[timestamp] method uri status_code`
    - Appends to `storage/logs/requests.log` using `Storage::append()` or `file_put_contents()`
    - Returns the response

**Key considerations**:
- Use `storage_path('logs/requests.log')` to get the full path
- Use `now()->toIso8601String()` for consistent timestamp format
- Use `$request->getMethod()` to get the HTTP method
- Use `$request->getRequestUri()` to get the full URI including query string
- Use `$response->getStatusCode()` after the response is created

### Step 2: Register Middleware in Kernel.php
- Open `app/Http/Kernel.php`
- Add `\App\Http\Middleware\LogRequests::class,` as the first item in the `$middleware` array
- This ensures it logs all requests before other middleware executes

### Step 3: Verify Log File Permissions
- The `storage/logs/` directory already exists (confirmed in exploration)
- File will be created automatically on first write
- Ensure the directory is writable by the web server (standard Laravel setup)

## Testing Strategy

### Manual Testing

**Test 1: Verify middleware creates log file**
- Start a fresh Laravel app or clear the requests.log
- Make a GET request to `/`
- Verify `storage/logs/requests.log` exists and contains:
  ```
  [2026-03-01T20:XX:XXZ] GET / 200
  ```

**Test 2: Multiple request types**
- Make requests with different methods:
  - `GET /` → should log with status 200
  - `GET /nonexistent` → should log with status 404
  - `POST /` → should log with status 405 or 200 depending on routes
  - `GET /api/users` → should log with appropriate status

**Test 3: Verify log format**
- Each line should follow the format: `[timestamp] method uri status_code`
- Timestamp should be ISO8601 format (e.g., `2026-03-01T20:15:45Z`)
- URI should include query string if present

**Test 4: Concurrent requests**
- Verify that multiple requests append to the same file without corruption
- Check that each request is logged once and only once

**Test 5: Error responses**
- Trigger a 5xx error to verify error responses are logged
- Verify 3xx redirects are logged with their status codes

### Automated Testing (Optional, but recommended)
- Unit test: Verify middleware correctly logs request details
- Feature test: Make HTTP requests and verify log file contents

## Risks and Edge Cases

### Risk 1: File Writing Permissions
**Issue**: If `storage/logs/` is not writable, log writing will silently fail in production.
**Mitigation**:
- Check Laravel's default storage directory permissions (usually handled by framework)
- Consider error handling to avoid exceptions that break the response

### Risk 2: Performance Impact
**Issue**: File I/O on every request could impact performance with high traffic.
**Mitigation**:
- File operations are relatively fast; at scale, consider buffering or async logging
- For now, synchronous file append is acceptable for a logging middleware

### Risk 3: Disk Space
**Issue**: Log file grows indefinitely.
**Mitigation**:
- Implement log rotation (could use Laravel's built-in logging or a separate rotation process)
- Document that administrators should monitor log file size
- Could be addressed in a follow-up task

### Risk 4: Sensitive Data in URIs
**Issue**: Query strings might contain sensitive data (passwords, tokens).
**Mitigation**:
- Log the full URI as requested (developers can filter logs if needed)
- Could implement URI sanitization in a future enhancement
- Document this behavior

### Risk 5: Response Status Not Captured Until End
**Issue**: Cannot capture status code before response is finalized.
**Mitigation**:
- Must write log after `$next($request)` returns
- This is the standard middleware pattern and is acceptable

### Edge Case 1: Requests That Don't Reach a Controller
**Issue**: Middleware runs for all requests, including those caught by error handlers.
**Expected behavior**: These should still be logged (e.g., 404 responses).
**Verification**: Test with nonexistent routes.

### Edge Case 2: HEAD Requests
**Issue**: Should be logged like any other request.
**Expected behavior**: Log with appropriate status code.
**Verification**: Test with HEAD requests if applicable.

### Edge Case 3: Long URIs
**Issue**: Very long query strings could make log lines very long.
**Expected behavior**: Log the full URI as-is (this is important for debugging).
**Verification**: No special handling needed.

## Rollback Plan

If the logging middleware causes issues:

### Option 1: Quick Disable (Preferred)
1. Open `app/Http/Kernel.php`
2. Comment out or remove the line: `\App\Http\Middleware\LogRequests::class,`
3. No code changes needed, just middleware registration

### Option 2: Delete and Revert
1. Delete `app/Http/Middleware/LogRequests.php`
2. Revert `app/Http/Kernel.php` to previous state
3. Use git: `git revert <commit-hash>`

### Option 3: Git Rollback
```bash
# View recent commits
git log --oneline -n 5

# Reset to previous state (if needed)
git reset --hard <previous-commit-hash>
```

### Cleanup
- The `storage/logs/requests.log` file can be safely deleted or archived
- It's not tracked by git and won't interfere with any future changes

## Success Criteria

✅ Middleware created at `app/Http/Middleware/LogRequests.php`
✅ Middleware registered in `app/Http/Kernel.php` global middleware array
✅ Log file created at `storage/logs/requests.log` on first request
✅ Each request logged with format: `[timestamp] method uri status_code`
✅ Middleware doesn't break or modify the request/response cycle
✅ Logging works for all HTTP methods and response codes
✅ No errors or exceptions thrown during logging

## Notes

- The middleware follows Laravel 10 conventions
- Uses PHP's `now()` helper (or Carbon) for timestamps
- Uses `Storage::append()` or `file_put_contents()` for file operations
- Integrates seamlessly with Laravel's existing middleware stack
- No database changes required
- No new dependencies required
