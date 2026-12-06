<?php

namespace App\Providers;

use App\Contracts\ChatAssistantInterface;
use App\Services\RuleBasedBloomAssistantService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ChatAssistantInterface::class, RuleBasedBloomAssistantService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
