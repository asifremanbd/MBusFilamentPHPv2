<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlertRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_id',
        'name',
        'type',
        'conditions',
        'is_active',
    ];

    protected $casts = [
        'conditions' => 'array',
        'is_active' => 'boolean',
    ];

    public function site()
    {
        return $this->belongsTo(Site::class);
    }

    public function alertEvents()
    {
        return $this->hasMany(AlertEvent::class);
    }

    public function activeEvents()
    {
        return $this->hasMany(AlertEvent::class)->where('is_resolved', false);
    }
}