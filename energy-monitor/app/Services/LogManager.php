<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class LogManager
{
    /**
     * Log security events
     */
    public static function security(string $event, array $context = []): void
    {
        $context = array_merge([
            'timestamp' => Carbon::now()->toISOString(),
            'user_id' => Auth::id(),
            'user_email' => Auth::user()?->email,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'session_id' => session()->getId(),
        ], $context);

        Log::channel('security')->info($event, $context);
    }

    /**
     * Log audit events for compliance
     */
    public static function audit(string $action, string $resource, array $context = []): void
    {
        $context = array_merge([
            'timestamp' => Carbon::now()->toISOString(),
            'user_id' => Auth::id(),
            'user_email' => Auth::user()?->email,
            'action' => $action,
            'resource' => $resource,
            'ip_address' => request()->ip(),
            'session_id' => session()->getId(),
        ], $context);

        Log::channel('audit')->info("User performed {$action} on {$resource}", $context);
    }

    /**
     * Log performance metrics
     */
    public static function performance(string $metric, float $value, array $context = []): void
    {
        $context = array_merge([
            'timestamp' => Carbon::now()->toISOString(),
            'metric' => $metric,
            'value' => $value,
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true),
        ], $context);

        Log::channel('performance')->info("Performance metric: {$metric}", $context);
    }

    /**
     * Log database operations
     */
    public static function database(string $operation, array $context = []): void
    {
        $context = array_merge([
            'timestamp' => Carbon::now()->toISOString(),
            'operation' => $operation,
            'user_id' => Auth::id(),
        ], $context);

        Log::channel('database')->info("Database operation: {$operation}", $context);
    }

    /**
     * Log critical errors that need immediate attention
     */
    public static function critical(string $message, array $context = []): void
    {
        $context = array_merge([
            'timestamp' => Carbon::now()->toISOString(),
            'user_id' => Auth::id(),
            'ip_address' => request()->ip(),
            'url' => request()->fullUrl(),
            'method' => request()->method(),
        ], $context);

        Log::channel('single')->critical($message, $context);
        
        // Also log to security channel for critical security events
        if (str_contains(strtolower($message), 'security') || 
            str_contains(strtolower($message), 'unauthorized') ||
            str_contains(strtolower($message), 'breach')) {
            Log::channel('security')->critical($message, $context);
        }
    }

    /**
     * Log API requests for monitoring
     */
    public static function apiRequest(Request $request, $response = null, float $duration = null): void
    {
        $context = [
            'timestamp' => Carbon::now()->toISOString(),
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'user_id' => Auth::id(),
            'request_size' => strlen($request->getContent()),
        ];

        if ($response) {
            $context['response_status'] = $response->getStatusCode();
            $context['response_size'] = strlen($response->getContent());
        }

        if ($duration) {
            $context['duration_ms'] = round($duration * 1000, 2);
        }

        Log::channel('single')->info('API Request', $context);
    }

    /**
     * Log failed login attempts
     */
    public static function failedLogin(string $email, string $reason = 'Invalid credentials'): void
    {
        self::security('Failed login attempt', [
            'email' => $email,
            'reason' => $reason,
            'attempts_count' => session()->get('login_attempts', 0) + 1,
        ]);
    }

    /**
     * Log successful login
     */
    public static function successfulLogin(string $email): void
    {
        self::security('Successful login', [
            'email' => $email,
        ]);
    }

    /**
     * Log logout events
     */
    public static function logout(string $email): void
    {
        self::security('User logout', [
            'email' => $email,
        ]);
    }

    /**
     * Log permission denied events
     */
    public static function permissionDenied(string $resource, string $action): void
    {
        self::security('Permission denied', [
            'resource' => $resource,
            'action' => $action,
            'user_role' => Auth::user()?->role,
        ]);
    }

    /**
     * Log data export events
     */
    public static function dataExport(string $type, int $recordCount): void
    {
        self::audit('export', $type, [
            'record_count' => $recordCount,
            'export_type' => $type,
        ]);
    }

    /**
     * Log configuration changes
     */
    public static function configurationChange(string $setting, $oldValue, $newValue): void
    {
        self::audit('configuration_change', $setting, [
            'setting' => $setting,
            'old_value' => $oldValue,
            'new_value' => $newValue,
        ]);
    }

    /**
     * Log slow queries
     */
    public static function slowQuery(string $sql, float $duration, array $bindings = []): void
    {
        self::database('slow_query', [
            'sql' => $sql,
            'duration_ms' => round($duration, 2),
            'bindings' => $bindings,
        ]);
    }

    /**
     * Log queue job failures
     */
    public static function queueJobFailed(string $jobClass, string $error, array $payload = []): void
    {
        Log::channel('single')->error('Queue job failed', [
            'timestamp' => Carbon::now()->toISOString(),
            'job_class' => $jobClass,
            'error' => $error,
            'payload' => $payload,
        ]);
    }

    /**
     * Log system health metrics
     */
    public static function systemHealth(array $metrics): void
    {
        self::performance('system_health', 0, $metrics);
    }
}