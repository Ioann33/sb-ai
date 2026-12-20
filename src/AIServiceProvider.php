<?php

namespace SecondBrain\AI;

use Illuminate\Support\ServiceProvider;
use SecondBrain\AI\Console\AiCatalogCommand;
use SecondBrain\AI\Console\AITestCommand;
use SecondBrain\AI\Contracts\AIClientInterface;
use SecondBrain\AI\Services\AiClientFactory;
use SecondBrain\AI\Services\AIService;
use SecondBrain\AI\Settings\AiSettingsProvider;

class AIServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ai.php', 'ai');

        $this->app->singleton(AiClientFactory::class);

        $this->app->singleton(AIClientInterface::class, function (): AIClientInterface {
            return $this->app->make(AiClientFactory::class)->make();
        });

        $this->app->singleton(AIService::class);
        $this->app->singleton(AiSettingsProvider::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->publishes([__DIR__.'/../stubs/ai.php' => config_path('ai.php')], 'ai-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                AITestCommand::class,
                AiCatalogCommand::class,
            ]);
        }
    }
}
