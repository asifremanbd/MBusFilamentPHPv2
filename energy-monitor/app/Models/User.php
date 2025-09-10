<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'email_notifications',
        'sms_notifications',
        'notification_critical_only',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'email_notifications' => 'boolean',
        'sms_notifications' => 'boolean',
        'notification_critical_only' => 'boolean',
    ];

    /**
     * Route notifications for the Vonage channel.
     */
    public function routeNotificationForVonage($notification)
    {
        return $this->phone;
    }

    /**
     * Check if user should receive notifications for given severity
     */
    public function shouldReceiveNotification(string $severity): bool
    {
        if ($this->notification_critical_only) {
            return $severity === 'critical';
        }
        
        return true;
    }

    /**
     * Get user's preferred notification channels
     */
    public function getNotificationChannels(): array
    {
        $channels = [];
        
        if ($this->email_notifications) {
            $channels[] = 'mail';
        }
        
        if ($this->sms_notifications && $this->phone) {
            $channels[] = 'vonage';
        }
        
        return $channels;
    }

    /**
     * Check if user is an admin
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Determine if the user can access the Filament admin panel
     */
    public function canAccessPanel(\Filament\Panel $panel): bool
    {
        return $this->isAdmin() || $this->isOperator();
    }

    /**
     * Check if user is an operator
     */
    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    /**
     * Simplified access control - admins can access everything, operators can access all data
     */
    public function canAccessDevice(int $deviceId): bool
    {
        return true; // Simplified: all authenticated users can access all devices
    }

    /**
     * Simplified access control - admins can access everything, operators can access all data
     */
    public function canAccessGateway(int $gatewayId): bool
    {
        return true; // Simplified: all authenticated users can access all gateways
    }

    /**
     * Get assigned devices for the user (simplified version - returns all devices)
     */
    public function getAssignedDevices()
    {
        // Simplified: return all devices for all users
        return \App\Models\Device::query();
    }
}
