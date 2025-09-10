<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Session;
use App\Traits\OptimizedQueries;

class Gateway extends Model
{
    use HasFactory, OptimizedQueries;

    protected $fillable = [
        'site_id',
        'name',
        'ip_host',
        'port',
        'server_id',
        'status',
        'last_seen_at',
    ];

    protected $casts = [
        'port' => 'integer',
        'server_id' => 'integer',
        'status' => 'string',
        'last_seen_at' => 'datetime',
    ];

    public static function rules(): array
    {
        return [
            'site_id' => 'required|exists:sites,id',
            'name' => 'required|string|max:255',
            'ip_host' => 'required|ip',
            'port' => 'required|integer|min:1|max:65535',
            'server_id' => 'required|integer|min:1|max:247|unique:gateways,server_id',
            'status' => 'in:online,offline,error',
        ];
    }

    public static function rulesForUpdate($id): array
    {
        $rules = self::rules();
        $rules['server_id'] = 'required|integer|min:1|max:247|unique:gateways,server_id,' . $id;
        return $rules;
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function activeDevices(): HasMany
    {
        return $this->hasMany(Device::class)->where('status', 'online');
    }

    public function devicesWithLatestReadings(): HasMany
    {
        return $this->hasMany(Device::class)->with('latestReading');
    }

    public function isOnline(): bool
    {
        return $this->status === 'online';
    }

    public function scopeOnline($query)
    {
        return $query->where('status', 'online');
    }

    public function scopeOffline($query)
    {
        return $query->where('status', 'offline');
    }

    public function scopeWithDeviceCount($query)
    {
        return $query->withCount('devices');
    }

    public function scopeWithActiveDeviceCount($query)
    {
        return $query->withCount(['devices as active_devices_count' => function ($query) {
            $query->where('status', 'online');
        }]);
    }

    public function scopeForDashboard($query)
    {
        return $query->with(['site', 'devices' => function ($query) {
            $query->select('id', 'gateway_id', 'name', 'type', 'status')
                  ->with('latestReading:id,device_id,ts,power_kw,energy_kwh');
        }]);
    }

    public function updateConnectivityStatus(): void
    {
        $isReachable = $this->checkConnectivity();
        
        $this->update([
            'status' => $isReachable ? 'online' : 'offline',
            'last_seen_at' => $isReachable ? now() : $this->last_seen_at,
        ]);
    }

    public function checkConnectivity(): bool
    {
        $connection = @fsockopen($this->ip_host, $this->port, $errno, $errstr, 5);
        
        if ($connection) {
            fclose($connection);
            return true;
        }
        
        return false;
    }
}
