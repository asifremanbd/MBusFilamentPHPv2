<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Providers\DatabaseServiceProvider;
use App\Services\LogManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DatabaseOptimize extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:optimize 
                            {--health : Run health check only}
                            {--tables : Optimize tables only}
                            {--metrics : Show performance metrics only}
                            {--all : Run all optimization tasks}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Optimize database performance and run health checks';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting database optimization...');
        
        try {
            if ($this->option('health')) {
                return $this->runHealthCheck();
            }
            
            if ($this->option('tables')) {
                return $this->optimizeTables();
            }
            
            if ($this->option('metrics')) {
                return $this->showMetrics();
            }
            
            if ($this->option('all')) {
                $this->runHealthCheck();
                $this->optimizeTables();
                $this->showMetrics();
                $this->runMaintenance();
                return Command::SUCCESS;
            }
            
            // Default: run health check and basic optimization
            $this->runHealthCheck();
            $this->runMaintenance();
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Database optimization failed: ' . $e->getMessage());
            LogManager::critical('Database optimization command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return Command::FAILURE;
        }
    }

    /**
     * Run database health check
     */
    private function runHealthCheck(): int
    {
        $this->info('Running database health check...');
        
        $health = DatabaseServiceProvider::checkHealth();
        
        $this->line('');
        $this->info('=== Database Health Report ===');
        
        // Display status
        $statusColor = match($health['status']) {
            'healthy' => 'green',
            'warning' => 'yellow',
            'unhealthy' => 'red',
            default => 'white'
        };
        
        $this->line("Status: <fg={$statusColor}>{$health['status']}</>");
        $this->line('');
        
        // Display checks
        if (!empty($health['checks'])) {
            $this->info('Health Checks:');
            foreach ($health['checks'] as $check => $result) {
                $color = match($result) {
                    'passed' => 'green',
                    'warning' => 'yellow',
                    'failed' => 'red',
                    default => 'white'
                };
                $this->line("  {$check}: <fg={$color}>{$result}</>");
            }
            $this->line('');
        }
        
        // Display key metrics
        if (!empty($health['metrics'])) {
            $this->info('Key Metrics:');
            
            $keyMetrics = [
                'database_size_mb' => 'Database Size (MB)',
                'threads_connected' => 'Active Connections',
                'threads_running' => 'Running Threads',
                'long_running_queries' => 'Long Running Queries',
            ];
            
            foreach ($keyMetrics as $key => $label) {
                if (isset($health['metrics'][$key])) {
                    $this->line("  {$label}: {$health['metrics'][$key]}");
                }
            }
        }
        
        // Display error if any
        if (isset($health['error'])) {
            $this->line('');
            $this->error('Error: ' . $health['error']);
        }
        
        $this->line('');
        
        // Log health check results
        LogManager::systemHealth($health['metrics'] ?? []);
        
        return $health['status'] === 'healthy' ? Command::SUCCESS : Command::FAILURE;
    }

    /**
     * Optimize database tables
     */
    private function optimizeTables(): int
    {
        $this->info('Optimizing database tables...');
        
        $results = DatabaseServiceProvider::optimizeTables();
        
        $this->line('');
        $this->info('=== Table Optimization Results ===');
        
        if (isset($results['error'])) {
            $this->error('Optimization failed: ' . $results['error']);
            return Command::FAILURE;
        }
        
        foreach ($results as $table => $result) {
            if ($table !== 'error') {
                $color = str_contains(strtolower($result), 'ok') ? 'green' : 'yellow';
                $this->line("  {$table}: <fg={$color}>{$result}</>");
            }
        }
        
        $this->line('');
        $this->info('Table optimization completed.');
        
        return Command::SUCCESS;
    }

    /**
     * Show performance metrics
     */
    private function showMetrics(): int
    {
        $this->info('Gathering performance metrics...');
        
        $metrics = DatabaseServiceProvider::getPerformanceMetrics();
        
        if (empty($metrics)) {
            $this->warn('No metrics available.');
            return Command::SUCCESS;
        }
        
        $this->line('');
        $this->info('=== Database Performance Metrics ===');
        
        // Group metrics by category
        $categories = [
            'Connection Metrics' => [
                'threads_connected' => 'Active Connections',
                'threads_running' => 'Running Threads',
                'max_used_connections' => 'Max Used Connections',
            ],
            'InnoDB Metrics' => [
                'innodb_buffer_pool_reads' => 'Buffer Pool Reads',
                'innodb_buffer_pool_read_requests' => 'Buffer Pool Read Requests',
                'innodb_rows_read' => 'Rows Read',
                'innodb_rows_inserted' => 'Rows Inserted',
                'innodb_rows_updated' => 'Rows Updated',
                'innodb_rows_deleted' => 'Rows Deleted',
            ],
            'Query Cache Metrics' => [
                'qcache_hits' => 'Cache Hits',
                'qcache_inserts' => 'Cache Inserts',
                'qcache_not_cached' => 'Not Cached',
                'qcache_queries_in_cache' => 'Queries in Cache',
            ],
        ];
        
        foreach ($categories as $category => $categoryMetrics) {
            $this->line('');
            $this->comment($category . ':');
            
            foreach ($categoryMetrics as $key => $label) {
                if (isset($metrics[$key])) {
                    $value = number_format($metrics[$key]);
                    $this->line("  {$label}: {$value}");
                }
            }
        }
        
        // Calculate and display derived metrics
        $this->line('');
        $this->comment('Derived Metrics:');
        
        if (isset($metrics['innodb_buffer_pool_reads']) && isset($metrics['innodb_buffer_pool_read_requests'])) {
            $hitRatio = $metrics['innodb_buffer_pool_read_requests'] > 0 
                ? (1 - ($metrics['innodb_buffer_pool_reads'] / $metrics['innodb_buffer_pool_read_requests'])) * 100
                : 0;
            $this->line("  Buffer Pool Hit Ratio: " . number_format($hitRatio, 2) . '%');
        }
        
        if (isset($metrics['qcache_hits']) && isset($metrics['qcache_inserts'])) {
            $total = $metrics['qcache_hits'] + $metrics['qcache_inserts'];
            $cacheHitRatio = $total > 0 ? ($metrics['qcache_hits'] / $total) * 100 : 0;
            $this->line("  Query Cache Hit Ratio: " . number_format($cacheHitRatio, 2) . '%');
        }
        
        $this->line('');
        
        return Command::SUCCESS;
    }

    /**
     * Run database maintenance tasks
     */
    private function runMaintenance(): int
    {
        $this->info('Running database maintenance tasks...');
        
        try {
            // Update table statistics
            $this->line('  - Updating table statistics...');
            $tables = DB::select('SHOW TABLES');
            $databaseName = config('database.connections.mysql.database');
            
            foreach ($tables as $table) {
                $tableName = $table->{"Tables_in_{$databaseName}"};
                DB::statement("ANALYZE TABLE {$tableName}");
            }
            
            // Flush query cache if enabled
            $this->line('  - Flushing query cache...');
            try {
                DB::statement('FLUSH QUERY CACHE');
            } catch (\Exception $e) {
                $this->warn('    Query cache flush failed (may not be enabled): ' . $e->getMessage());
            }
            
            // Log maintenance completion
            LogManager::database('maintenance_completed', [
                'tables_analyzed' => count($tables),
            ]);
            
            $this->info('Database maintenance completed.');
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Database maintenance failed: ' . $e->getMessage());
            LogManager::database('maintenance_failed', [
                'error' => $e->getMessage(),
            ]);
            return Command::FAILURE;
        }
    }
}