<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationTarget extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_id',
        'user_id',
        'name',
        'email',
        'type',
        'alert_types',
        'is_active',
    ];

    protected $casts = [
        'alert_types' => 'array',
        'is_active' => 'boolean',
    ];

    public function site()
    {
        return $this->belongsTo(Site::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function shouldReceiveAlert($alertType)
    {
        if (!$this->is_active) {
            return false;
        }

        if (empty($this->alert_types)) {
            return true; // Receive all alerts if no specific types set
        }

        return in_array($alertType, $this->alert_types);
    }
}