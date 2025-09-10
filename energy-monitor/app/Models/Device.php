<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Register;
use App\Traits\OptimizedQueries;

class Device extends Model
{
    use HasFactory, OptimizedQueries;

    protected $fillable = [
        'gateway_id',
        'name',
        'type',
        'register_map',
        'status',
        'last_seen_at',
        'error_message',
    ];

    protected $casts = [
        'register_map' => 'array',
        'last_seen_at' => 'datetime',
    ];

    /**
     * Get the validation rules that apply to the model.
     */
    public static function rules($id = null): array
    {
        return [
            'gateway_id' => 'required|exists:gateways,id',
            'name' => 'required|string|max:255',
            'type' => 'required|in:energy_meter,pulse_counter,sensor,other',
            'register_map' => 'nullable|json',
        ];
    }

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(Gateway::class);
    }

    public function site()
    {
        return $this->hasOneThrough(Site::class, Gateway::class, 'id', 'id', 'gateway_id', 'site_id');
    }

    public function readings(): HasMany
    {
        return $this->hasMany(Reading::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(AlertEvent::class);
    }

    public function registers(): HasMany
    {
        return $this->hasMany(Register::class);
    }

    public function latestReading()
    {
        return $this->hasOne(Reading::class)->latest('ts');
    }

    public function recentReadings($hours = 24)
    {
        return $this->hasMany(Reading::class)
                    ->where('ts', '>=', now()->subHours($hours))
                    ->orderBy('ts', 'desc');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'online');
    }

    public function scopeWithGateway($query)
    {
        return $query->with('gateway:id,name,ip_host,status');
    }

    public function scopeWithLatestReading($query)
    {
        return $query->with(['latestReading' => function ($query) {
            $query->select('id', 'device_id', 'ts', 'voltage', 'current', 'power_kw', 'energy_kwh');
        }]);
    }

    public function scopeForDashboard($query)
    {
        return $query->select('id', 'gateway_id', 'name', 'type', 'status', 'last_seen_at')
                     ->with([
                         'gateway:id,name,status',
                         'latestReading:id,device_id,ts,power_kw,energy_kwh'
                     ]);
    }
}
