<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait OptimizedQueries
{
    /**
     * Scope to select only essential columns for list views
     */
    public function scopeForList(Builder $query, array $columns = ['*']): Builder
    {
        return $query->select($columns);
    }

    /**
     * Scope to eager load relationships efficiently
     */
    public function scopeWithOptimizedRelations(Builder $query, array $relations = []): Builder
    {
        return $query->with($relations);
    }

    /**
     * Scope to add pagination with optimized counting
     */
    public function scopeOptimizedPaginate(Builder $query, int $perPage = 15): Builder
    {
        return $query->simplePaginate($perPage);
    }

    /**
     * Scope to limit results for performance
     */
    public function scopeLimitForPerformance(Builder $query, int $limit = 1000): Builder
    {
        return $query->limit($limit);
    }

    /**
     * Scope to use index hints for MySQL
     */
    public function scopeUseIndex(Builder $query, string $index): Builder
    {
        $table = $this->getTable();
        return $query->from(\DB::raw("{$table} USE INDEX ({$index})"));
    }

    /**
     * Scope to force index usage for MySQL
     */
    public function scopeForceIndex(Builder $query, string $index): Builder
    {
        $table = $this->getTable();
        return $query->from(\DB::raw("{$table} FORCE INDEX ({$index})"));
    }

    /**
     * Get optimized chunk size based on table size
     */
    public function getOptimizedChunkSize(): int
    {
        $count = $this->count();
        
        if ($count < 1000) {
            return 100;
        } elseif ($count < 10000) {
            return 500;
        } elseif ($count < 100000) {
            return 1000;
        } else {
            return 2000;
        }
    }

    /**
     * Chunk query with optimized size
     */
    public function scopeOptimizedChunk(Builder $query, callable $callback): void
    {
        $chunkSize = $this->getOptimizedChunkSize();
        $query->chunk($chunkSize, $callback);
    }
}