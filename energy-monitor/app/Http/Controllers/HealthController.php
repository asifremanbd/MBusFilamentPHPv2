<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class HealthController extends Controller
{
    public function check()
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
            'storage' => $this->checkStorage(),
            'queue' => $this->checkQueue(),
            'performance' => $this->checkPerformance(),
            'security' => $this->checkSecurity(),
            'python_service' => $this->checkPythonService(),
        ];

        $allHealthy = collect($checks)->every(fn($check) => $check['status'] === 'ok');

        return response()->json([
            'status' => $allHealthy ? 'healthy' : 'unhealthy',
            'timestamp' => now()->toISOString(),
            'checks' => $checks,
            'version' => config('app.version', '1.0.0'),
            'environment' => app()->environment(),
            'uptime' => $this->getUptime(),
            'system' => $this->getSystemInfo(),
        ], $allHealthy ? 200 : 503);
    }

    /**
     * Detailed health check for monitoring systems
     */
    public function detailed()
    {
        return response()->json([
            'status' => 'healthy',
            'timestamp' => now()->toISOString(),
            'system' => $this->getDetailedSystemInfo(),
            'performance' => $this->getPerformanceMetrics(),
            'security' => $this->getSecurityStatus(),
            'database' => $this->getDatabaseMetrics(),
            'cache' => $this->getCacheMetrics(),
        ]);
    }

    private function checkDatabase(): array
    {
        try {
            DB::connection()->getPdo();
            $count = DB::table('migrations')->count();
            
            return [
                'status' => 'ok',
                'message' => "Database connected, {$count} migrations found",
                'response_time' => $this->measureTime(fn() => DB::select('SELECT 1'))
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Database connection failed: ' . $e->getMessage()
            ];
        }
    }

    private function checkCache(): array
    {
        try {
            $key = 'health_check_' . time();
            Cache::put($key, 'test', 10);
            $value = Cache::get($key);
            Cache::forget($key);

            return [
                'status' => $value === 'test' ? 'ok' : 'error',
                'message' => $value === 'test' ? 'Cache working' : 'Cache not working',
                'driver' => config('cache.default')
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Cache error: ' . $e->getMessage()
            ];
        }
    }

    private function checkStorage(): array
    {
        try {
            $testFile = 'health_check_' . time() . '.txt';
            Storage::put($testFile, 'test');
            $exists = Storage::exists($testFile);
            Storage::delete($testFile);

            return [
                'status' => $exists ? 'ok' : 'error',
                'message' => $exists ? 'Storage working' : 'Storage not working',
                'disk' => config('filesystems.default')
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Storage error: ' . $e->getMessage()
            ];
        }
    }

    private function checkQueue(): array
    {
        try {
            $connection = config('queue.default');
            $size = \Queue::size();

            return [
                'status' => 'ok',
                'message' => "Queue working, {$size} jobs pending",
                'connection' => $connection
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Queue error: ' . $e->getMessage()
            ];
        }
    }

    private function checkPerformance(): array
    {
        try {
            $memoryUsage = memory_get_usage(true);
            $memoryLimit = ini_get('memory_limit');
            $memoryPercent = $memoryLimit !== '-1' ? 
                round(($memoryUsage / $this->parseMemoryLimit($memoryLimit)) * 100, 2) : 0;

            $opcacheStatus = extension_loaded('Zend OPcache') && opcache_get_status();
            
            return [
                'status' => $memoryPercent < 80 ? 'ok' : 'warning',
                'memory_usage' => $this->formatBytes($memoryUsage),
                'memory_limit' => $memoryLimit,
                'memory_percent' => $memoryPercent . '%',
                'opcache_enabled' => $opcacheStatus,
                'php_version' => PHP_VERSION,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Performance check failed: ' . $e->getMessage()
            ];
        }
    }

    private function checkSecurity(): array
    {
        try {
            $issues = [];
            
            if (config('app.debug') && app()->environment('production')) {
                $issues[] = 'Debug mode enabled in production';
            }
            
            if (!config('production.security.force_https') && app()->environment('production')) {
                $issues[] = 'HTTPS not enforced';
            }
            
            if (!config('production.security.secure_headers')) {
                $issues[] = 'Security headers disabled';
            }

            return [
                'status' => empty($issues) ? 'ok' : 'warning',
                'issues' => $issues,
                'https_enforced' => config('production.security.force_https'),
                'security_headers' => config('production.security.secure_headers'),
                'csrf_protection' => config('production.security.csrf_protection'),
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Security check failed: ' . $e->getMessage()
            ];
        }
    }

    private function checkPythonService(): array
    {
        try {
            // Check if Python service health endpoint is available
            $pythonHealthUrl = env('PYTHON_SERVICE_HEALTH_URL', 'http://localhost:8001/health');
            
            $context = stream_context_create([
                'http' => [
                    'timeout' => 5,
                    'method' => 'GET',
                ]
            ]);
            
            $response = @file_get_contents($pythonHealthUrl, false, $context);
            
            if ($response !== false) {
                $data = json_decode($response, true);
                return [
                    'status' => 'ok',
                    'message' => 'Python service responding',
                    'service_status' => $data['status'] ?? 'unknown',
                ];
            } else {
                return [
                    'status' => 'warning',
                    'message' => 'Python service not responding or not configured',
                ];
            }
        } catch (\Exception $e) {
            return [
                'status' => 'warning',
                'message' => 'Python service check failed: ' . $e->getMessage()
            ];
        }
    }

    private function getUptime(): string
    {
        if (function_exists('sys_getloadavg')) {
            $uptime = shell_exec('uptime');
            return trim($uptime) ?: 'Unknown';
        }
        return 'Unknown';
    }

    private function getSystemInfo(): array
    {
        return [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'os' => PHP_OS,
        ];
    }

    private function getDetailedSystemInfo(): array
    {
        return array_merge($this->getSystemInfo(), [
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'post_max_size' => ini_get('post_max_size'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'extensions' => [
                'opcache' => extension_loaded('Zend OPcache'),
                'redis' => extension_loaded('redis'),
                'pdo_mysql' => extension_loaded('pdo_mysql'),
                'curl' => extension_loaded('curl'),
                'gd' => extension_loaded('gd'),
            ],
        ]);
    }

    private function getPerformanceMetrics(): array
    {
        $memoryUsage = memory_get_usage(true);
        $memoryPeak = memory_get_peak_usage(true);
        
        return [
            'memory_usage' => $this->formatBytes($memoryUsage),
            'memory_peak' => $this->formatBytes($memoryPeak),
            'load_average' => function_exists('sys_getloadavg') ? sys_getloadavg() : null,
            'opcache_status' => extension_loaded('Zend OPcache') ? opcache_get_status(false) : null,
        ];
    }

    private function getSecurityStatus(): array
    {
        return [
            'app_debug' => config('app.debug'),
            'app_env' => app()->environment(),
            'https_enforced' => config('production.security.force_https'),
            'security_headers' => config('production.security.secure_headers'),
            'session_secure' => config('session.secure'),
            'session_http_only' => config('session.http_only'),
            'csrf_protection' => config('production.security.csrf_protection'),
        ];
    }

    private function getDatabaseMetrics(): array
    {
        try {
            $connectionName = config('database.default');
            $connection = DB::connection();
            
            return [
                'connection' => $connectionName,
                'driver' => $connection->getDriverName(),
                'database' => $connection->getDatabaseName(),
                'query_count' => DB::getQueryLog() ? count(DB::getQueryLog()) : 0,
            ];
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private function getCacheMetrics(): array
    {
        try {
            $driver = config('cache.default');
            $store = Cache::getStore();
            
            $metrics = [
                'driver' => $driver,
                'store_class' => get_class($store),
            ];
            
            // Redis-specific metrics
            if ($driver === 'redis' && method_exists($store, 'connection')) {
                try {
                    $redis = $store->connection();
                    $info = $redis->info();
                    $metrics['redis_version'] = $info['redis_version'] ?? 'unknown';
                    $metrics['connected_clients'] = $info['connected_clients'] ?? 0;
                    $metrics['used_memory'] = $info['used_memory_human'] ?? 'unknown';
                } catch (\Exception $e) {
                    $metrics['redis_error'] = $e->getMessage();
                }
            }
            
            return $metrics;
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private function parseMemoryLimit(string $limit): int
    {
        if ($limit === '-1') {
            return PHP_INT_MAX;
        }
        
        $unit = strtolower(substr($limit, -1));
        $value = (int) substr($limit, 0, -1);
        
        switch ($unit) {
            case 'g':
                return $value * 1024 * 1024 * 1024;
            case 'm':
                return $value * 1024 * 1024;
            case 'k':
                return $value * 1024;
            default:
                return (int) $limit;
        }
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= pow(1024, $pow);
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }

    private function measureTime(callable $callback): string
    {
        $start = microtime(true);
        $callback();
        $end = microtime(true);
        
        return round(($end - $start) * 1000, 2) . 'ms';
    }
}