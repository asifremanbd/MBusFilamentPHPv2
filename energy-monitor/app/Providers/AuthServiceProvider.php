<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        \App\Models\Device::class => \App\Policies\DevicePolicy::class,
        \App\Models\Gateway::class => \App\Policies\GatewayPolicy::class,
        \App\Models\Alert::class => \App\Policies\AlertPolicy::class,
        \App\Models\User::class => \App\Policies\UserPolicy::class,
        \App\Models\Site::class => \App\Policies\SitePolicy::class,
        \App\Models\AlertRule::class => \App\Policies\AlertRulePolicy::class,
        \App\Models\NotificationTarget::class => \App\Policies\NotificationTargetPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        //
    }
}
