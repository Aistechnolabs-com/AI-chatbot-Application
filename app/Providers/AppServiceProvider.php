<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use App\Providers\TelescopeServiceProvider;

use App\Models\General;
use App\Models\Client;
use App\Observers\AiLogObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind ChatwootService to automatically use active configuration
        $this->app->bind(\App\Services\ChatwootService::class, function ($app) {
            return \App\Services\ChatwootService::withActiveConfig();
        });

        // telescope
        if ($this->app->environment(['local', 'production']) && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register Event Listeners
        \Illuminate\Support\Facades\Event::listen(
            \App\Events\ConversationAssignmentChanged::class,
            \App\Listeners\SendAssignmentNotification::class
        );
        \Illuminate\Support\Facades\Event::listen(
            \App\Events\ConversationOwnershipTransferred::class,
            \App\Listeners\SendAssignmentNotification::class
        );

        // Register Observers
        General::observe(AiLogObserver::class);
        Client::observe(AiLogObserver::class);

        // Force URL scheme based on APP_URL (handles ngrok and production HTTPS)
        $appUrl = config('app.url');
        if ($appUrl && str_starts_with($appUrl, 'https://')) {
            URL::forceScheme('https');
        } elseif (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        // Share Novu App ID with all views
        view()->share('novuAppId', config('services.novu.app_id'));
    }

}
