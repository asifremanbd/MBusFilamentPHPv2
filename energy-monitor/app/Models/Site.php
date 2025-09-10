<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'timezone',
    ];

    protected $casts = [
        'timezone' => 'string',
    ];

    public function gateways(): HasMany
    {
        return $this->hasMany(Gateway::class);
    }

    public function notificationTargets(): HasMany
    {
        return $this->hasMany(NotificationTarget::class);
    }

    public function devices()
    {
        return $this->hasManyThrough(Device::class, Gateway::class);
    }

    public function alertRules()
    {
        return $this->hasMany(AlertRule::class);
    }

    public function alertEvents()
    {
        return $this->hasManyThrough(AlertEvent::class, AlertRule::class, 'site_id', 'alert_rule_id');
    }
}