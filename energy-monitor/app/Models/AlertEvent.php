<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlertEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'alert_rule_id',
        'device_id',
        'severity',
        'message',
        'data',
        'triggered_at',
        'resolved_at',
        'is_resolved',
    ];

    protected $casts = [
        'data' => 'array',
        'triggered_at' => 'datetime',
        'resolved_at' => 'datetime',
        'is_resolved' => 'boolean',
    ];

    public function alertRule()
    {
        return $this->belongsTo(AlertRule::class);
    }

    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    public function site()
    {
        return $this->hasOneThrough(Site::class, AlertRule::class, 'id', 'id', 'alert_rule_id', 'site_id');
    }

    public function resolve()
    {
        $this->update([
            'is_resolved' => true,
            'resolved_at' => now(),
        ]);
    }
}