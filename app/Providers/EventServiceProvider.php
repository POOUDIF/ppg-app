<?php

namespace App\Providers;

use App\Events\OnLoggingActivity;
use App\Listeners\HandleLoggingActivity;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        OnLoggingActivity::class => [
            HandleLoggingActivity::class,
        ],
    ];

    public function boot()
    {
        parent::boot();
    }
}
