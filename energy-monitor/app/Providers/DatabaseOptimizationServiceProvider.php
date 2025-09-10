<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DatabaseOptimizationServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->configureConnectionPooling();
        $this->configureQueryOptimization();
        $this->configureQueryLogging();
    }

    /**
     * Configure database connection pooling
     */
    private function configureConnectionPooling(): void
    {
        // Set connection pool settings for MySQL
        DB::connection()->getPdo()->setAttribute(\PDO::ATTR_PERSISTENT, config('database.connections.mysql.pool.persistent', false));
        
        // Configure connection timeout
        DB::connection()->getPdo()->setAttribute(\PDO::ATTR_TIMEOUT, config('database.connections.mysql.pool.timeout', 30));
        
        // Enable buffered queries for better memory usage
        DB::connection()->getPdo()->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
    }

    /**
     * Configure query optimization settings
     */
    private function configureQueryOptimization(): void
    {
        // Set session-level MySQL optimizations
        $optimizations = [
            // Query cache settings
            "SET SESSION query_cache_type = 'ON'",
            "SET SESSION query_cache_size = 67108864", // 64MB
            
            // Buffer settings for better performance
            "SET SESSION sort_buffer_size = 2097152", // 2MB
            "SET SESSION read_buffer_size = 131072", // 128KB
            "SET SESSION read_rnd_buffer_size = 262144", // 256KB
            
            // InnoDB optimizations
            "SET SESSION innodb_adaptive_hash_index = 1",
            "SET SESSION innodb_stats_on_metadata = 0",
        ];

        foreach ($optimizations as $sql) {
            try {
                DB::statement($sql);
            } catch (\Exception $e) {
                // Log but don't fail - some settings may not be available
                Log::debug("Database optimization setting skipped: {$sql}", ['error' => $e->getMessage()]);
            }
        }
    }

    /**
     * Configure query logging for performance monitoring
     */
    private function configureQueryLogging(): void
    {
        if (config('app.debug') && config('database.log_queries', false)) {
            DB::listen(function (QueryExecuted $query) {
                if ($query->time > 100) { // Log slow queries (>100ms)
                    Log::warning('Slow query detected', [
                        'sql' => $query->sql,
                        'bindings' => $query->bindings,
                        'time' => $query->time . 'ms',
                        'connection' => $query->connectionName,
                    ]);
                }
            });
        }
    }
}