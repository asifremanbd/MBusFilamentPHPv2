<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\OptimizedQueries;

class Reading extends Model
{
    use HasFactory, OptimizedQueries;

    protected $fillable = [
        'device_id',
        'ts',
        'voltage',
        'current',
        'power_kw',
        'energy_kwh',
        'pulse_count',
        'raw',
    ];

    protected $casts = [
        'ts' => 'datetime',
        'voltage' => 'decimal:2',
        'current' => 'decimal:2',
        'power_kw' => 'decimal:4',
        'energy_kwh' => 'decimal:4',
        'pulse_count' => 'integer',
        'raw' => 'array',
    ];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    public function site()
    {
        return $this->hasOneThrough(Site::class, Device::class, 'id', 'id', 'device_id', 'gateway_id')
            ->join('gateways', 'gateways.id', '=', 'devices.gateway_id');
    }

    public function scopeRecent($query, $hours = 24)
    {
        return $query->where('ts', '>=', now()->subHours($hours));
    }

    public function scopeForDevice($query, $deviceId)
    {
        return $query->where('device_id', $deviceId);
    }

    public function scopeForTimeRange($query, $start, $end)
    {
        return $query->whereBetween('ts', [$start, $end]);
    }

    public function scopeWithPower($query)
    {
        return $query->whereNotNull('power_kw');
    }

    public function scopeWithEnergy($query)
    {
        return $query->whereNotNull('energy_kwh');
    }

    public function scopeForChart($query, $deviceId, $hours = 24)
    {
        return $query->select('ts', 'power_kw', 'energy_kwh')
                     ->where('device_id', $deviceId)
                     ->where('ts', '>=', now()->subHours($hours))
                     ->orderBy('ts');
    }
}
