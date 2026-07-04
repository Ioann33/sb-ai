<?php

namespace SecondBrain\AI;

use Illuminate\Support\ServiceProvider;
use SecondBrain\AI\Console\AITestCommand;
use SecondBrain\AI\Contracts\AIProviderInterface;
use SecondBrain\AI\Providers\OpenAIProvider;
use SecondBrain\AI\Services\AIService;

class AIServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ai.php', 'ai');

        $this->app->singleton(AIProviderInterface::class, function (): AIProviderInterface {
            $provider = config('ai.default', 'openai');
            $config = config("ai.providers.{$provider}", []);

            return match ($provider) {
                'openai' => new OpenAIProvider(
                    apiKey: (string) ($config['api_key'] ?? ''),
                    model: (string) ($config['model'] ?? 'gpt-4o-mini'),
                    baseUrl: (string) ($config['base_url'] ?? 'https://api.openai.com/v1'),
                    webSearch: (bool) ($config['web_search'] ?? false),
                ),
                default => throw new \InvalidArgumentException("Unknown AI provider: {$provider}"),
            };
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
