<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogRequests
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Capture the timestamp before the request is processed
        $timestamp = now()->utc()->format('Y-m-d\TH:i:s\Z');
        $method = $request->getMethod();
        $uri = $request->getRequestUri();

        // Process the request and get the response
        $response = $next($request);

        // Get the response status code
        $statusCode = $response->getStatusCode();

        // Format the log entry
        $logEntry = "[{$timestamp}] {$method} {$uri} {$statusCode}";

        // Append to the requests.log file
        $logPath = storage_path('logs/requests.log');
        file_put_contents($logPath, $logEntry . PHP_EOL, FILE_APPEND);

        return $response;
    }
}
