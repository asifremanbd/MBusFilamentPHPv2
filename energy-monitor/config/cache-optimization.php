<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Cache Optimization Configuration
    |--------------------------------------------------------------------------
    |
    | Advanced caching strategies for optimal performance
    |
    */

    'strategies' => [
        'database_queries' => [
            'enabled' => true,
            'ttl' => 300, // 5 minutes
            'tags' => ['database', 'queries'],
        ],
        
        'api_responses' => [
            'enabled' => true,
            'ttl' => 600, // 10 minutes
            'tags' => ['api', 'responses'],
        ],
        
        'dashboard_widgets' => [
            'enabled' => true,
            'ttl' => 180, // 3 minutes
            'tags' => ['dashboard', 'widgets'],
        ],
        
        'device_readings' => [
            'enabled' => true,
            'ttl' => 60, // 1 minute
            'tags' => ['devices', 'readings'],
        ],
        
        'user_sessions' => [
            'enabled' => true,
            'ttl' => 1800, // 30 minutes
            'tags' => ['users', 'sessions'],
        ],
    ],

    'invalidation' => [
        'auto_invalidate' => true,
        'cascade_invalidation' => true,
        'batch_invalidation' => true,
    ],

    'compression' => [
        'enabled' => true,
        'algorithm' => 'gzip',
        'level' => 6,
        'min_size' => 1024, // bytes
    ],

    'monitoring' => [
        'hit_rate_tracking' => true,
        'performance_metrics' => true,
        'memory_usage_tracking' => true,
    ],

    'preloading' => [
        'enabled' => true,
        'critical_data' => [
            'active_gateways',
            'device_configurations',
            'user_permissions',
            'system_settings',
        ],
        'schedule' => '*/5 * * * *', // Every 5 minutes
    ],
];