<?php

namespace SecondBrain\AI;

use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use SecondBrain\AI\Clients\GeminiClient;
use SecondBrain\AI\Clients\OpenAIClient;
use SecondBrain\AI\Console\AITestCommand;
use SecondBrain\AI\Contracts\AIClientInterface;
use SecondBrain\AI\Contracts\TranslationAIClientInterface;
use SecondBrain\AI\Services\AIService;

class AIServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ai.php', 'ai');

        $this->app->singleton(AIClientInterface::class, function (): AIClientInterface {
            $client = (string) config('ai.default', 'openai');
            $config = config("ai.clients.{$client}", []);

            return match ($client) {
                'openai' => new OpenAIClient(
                    apiKey: (string) ($config['api_key'] ?? ''),
                    model: (string) ($config['model'] ?? 'gpt-4o-mini'),
                    baseUrl: (string) ($config['base_url'] ?? 'https://api.openai.com/v1'),
                    webSearch: (bool) ($config['web_search'] ?? false),
                ),
                'openrouter' => new OpenAIClient(
                    apiKey: (string) ($config['api_key'] ?? ''),
                    model: (string) ($config['model'] ?? 'deepseek/deepseek-r1:free'),
                    baseUrl: (string) ($config['base_url'] ?? 'https://openrouter.ai/api/v1'),
                    webSearch: (bool) ($config['web_search'] ?? false),
                ),
                'gemini' => new GeminiClient(
                    apiKey: (string) ($config['api_key'] ?? ''),
                    model: (string) ($config['model'] ?? 'gemini-3.5-flash'),
                    baseUrl: (string) ($config['base_url'] ?? 'https://generativelanguage.googleapis.com/v1beta'),
                    webSearch: (bool) ($config['web_search'] ?? false),
                ),
                default => throw new InvalidArgumentException("Unsupported AI client: {$client}"),
            };
        });

        $this->app->singleton(AIService::class);

        $this->app->singleton(TranslationAIClientInterface::class, function (): TranslationAIClientInterface {
            $client = (string) config('ai.translation_client', 'openai_translate');
            $config = config("ai.clients.{$client}", []);

            return match ($client) {
                'openai_translate', 'openrouter' => new OpenAIClient(
                    apiKey: (string) ($config['api_key'] ?? ''),
                    model: (string) ($config['model'] ?? 'gpt-4o-mini'),
                    baseUrl: (string) ($config['base_url'] ?? 'https://api.openai.com/v1'),
                    webSearch: (bool) ($config['web_search'] ?? false),
                ),
                'gemini' => new GeminiClient(
                    apiKey: (string) ($config['api_key'] ?? ''),
                    model: (string) ($config['model'] ?? 'gemini-1.5-flash'),
                    baseUrl: (string) ($config['base_url'] ?? 'https://generativelanguage.googleapis.com/v1beta'),
                    webSearch: (bool) ($config['web_search'] ?? false),
                ),
                default => throw new InvalidArgumentException("Unsupported AI translation client: {$client}"),
            };
        });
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
