<?php

namespace SecondBrain\AI;

use Illuminate\Support\ServiceProvider;
use SecondBrain\AI\Console\AITestCommand;
use SecondBrain\AI\Contracts\AIClientInterface;
use SecondBrain\AI\Services\AiClientFactory;
use SecondBrain\AI\Services\AIService;

class AIServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiClientFactory::class);

        $this->app->singleton(AIClientInterface::class, function (): AIClientInterface {
            return $this->app->make(AiClientFactory::class)->make();
        });

        $this->app->singleton(AIService::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                AITestCommand::class,
            ]);
        }
    }
}
