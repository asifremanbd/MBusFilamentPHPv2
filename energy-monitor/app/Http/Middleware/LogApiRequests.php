<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\LogManager;
use Illuminate\Support\Facades\Log;

class LogApiRequests
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);
        
        // Log the incoming request
        $this->logIncomingRequest($request);
        
        $response = $next($request);
        
        $duration = microtime(true) - $startTime;
        
        // Log the response
        $this->logResponse($request, $response, $duration);
        
        return $response;
    }
    
    /**
     * Log incoming API request
     */
    private function logIncomingRequest(Request $request): void
    {
        // Only log API routes
        if (!$request->is('api/*')) {
            return;
        }
        
        $context = [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'headers' => $this->sanitizeHeaders($request->headers->all()),
            'query_params' => $request->query(),
            'request_size' => strlen($request->getContent()),
        ];
        
        // Log request body for POST/PUT/PATCH (but sanitize sensitive data)
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH'])) {
            $context['body'] = $this->sanitizeRequestBody($request->all());
        }
        
        Log::channel('single')->info('API Request Incoming', $context);
    }
    
    /**
     * Log API response
     */
    private function logResponse(Request $request, Response $response, float $duration): void
    {
        // Only log API routes
        if (!$request->is('api/*')) {
            return;
        }
        
        $context = [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'status_code' => $response->getStatusCode(),
            'duration_ms' => round($duration * 1000, 2),
            'response_size' => strlen($response->getContent()),
            'memory_usage' => memory_get_usage(true),
        ];
        
        // Log response body for errors (but limit size)
        if ($response->getStatusCode() >= 400) {
            $responseContent = $response->getContent();
            if (strlen($responseContent) > 1000) {
                $responseContent = substr($responseContent, 0, 1000) . '... (truncated)';
            }
            $context['response_body'] = $responseContent;
        }
        
        // Determine log level based on status code
        $logLevel = $this->getLogLevel($response->getStatusCode());
        
        Log::channel('single')->{$logLevel}('API Response', $context);
        
        // Log performance metrics for slow requests
        if ($duration > 2.0) { // Requests taking more than 2 seconds
            LogManager::performance('slow_api_request', $duration, [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
            ]);
        }
        
        // Log security events for suspicious activity
        if ($response->getStatusCode() === 401) {
            LogManager::security('Unauthorized API access attempt', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
            ]);
        }
        
        if ($response->getStatusCode() === 403) {
            LogManager::permissionDenied($request->fullUrl(), $request->method());
        }
    }
    
    /**
     * Sanitize request headers to remove sensitive information
     */
    private function sanitizeHeaders(array $headers): array
    {
        $sensitiveHeaders = [
            'authorization',
            'x-api-key',
            'x-auth-token',
            'cookie',
            'x-csrf-token',
        ];
        
        foreach ($sensitiveHeaders as $header) {
            if (isset($headers[$header])) {
                $headers[$header] = ['[REDACTED]'];
            }
        }
        
        return $headers;
    }
    
    /**
     * Sanitize request body to remove sensitive information
     */
    private function sanitizeRequestBody(array $body): array
    {
        $sensitiveFields = [
            'password',
            'password_confirmation',
            'token',
            'api_key',
            'secret',
            'credit_card',
            'ssn',
            'social_security',
        ];
        
        foreach ($sensitiveFields as $field) {
            if (isset($body[$field])) {
                $body[$field] = '[REDACTED]';
            }
        }
        
        // Recursively sanitize nested arrays
        foreach ($body as $key => $value) {
            if (is_array($value)) {
                $body[$key] = $this->sanitizeRequestBody($value);
            }
        }
        
        return $body;
    }
    
    /**
     * Get appropriate log level based on HTTP status code
     */
    private function getLogLevel(int $statusCode): string
    {
        if ($statusCode >= 500) {
            return 'error';
        }
        
        if ($statusCode >= 400) {
            return 'warning';
        }
        
        return 'info';
    }
}