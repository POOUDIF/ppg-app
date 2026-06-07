<?php

namespace App\Providers;

use App\AppConfig;
use App\Policies\AppConfigPolicy;
use App\Policies\UserPolicy;
use App\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        User::class => UserPolicy::class,
        AppConfig::class => AppConfigPolicy::class,
    ];

    public function boot()
    {
        $this->registerPolicies();
    }
}
