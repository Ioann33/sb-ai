<?php

namespace SecondBrain\AI\Services;

use InvalidArgumentException;
use SecondBrain\AI\Clients\GeminiClient;
use SecondBrain\AI\Clients\OpenAIClient;
use SecondBrain\AI\Contracts\AIClientInterface;
use SecondBrain\AI\Support\AiClientConfig;

final class AiClientFactory
{
    public function make(?string $client = null, ?array $config = null): AIClientInterface
    {
        $client = $client ?? AiClientConfig::activeProvider();
        $config = $config ?? AiClientConfig::for($client);

        return match ($client) {
            'openai' => new OpenAIClient(
                apiKey: (string) ($config['api_key'] ?? ''),
                model: (string) ($config['model'] ?? 'gpt-4o-mini'),
                baseUrl: (string) ($config['base_url'] ?? 'https://api.openai.com/v1'),
                webSearch: (bool) ($config['web_search'] ?? false),
            ),
            'openrouter' => new OpenAIClient(
                apiKey: (string) ($config['api_key'] ?? ''),
                model: (string) ($config['model'] ?? 'deepseek/deepseek-r1'),
                baseUrl: (string) ($config['base_url'] ?? 'https://openrouter.ai/api/v1'),
                webSearch: (bool) ($config['web_search'] ?? false),
                readInputTokens: false,
            ),
            'gemini' => new GeminiClient(
                apiKey: (string) ($config['api_key'] ?? ''),
                model: (string) ($config['model'] ?? 'gemini-3.5-flash'),
                baseUrl: (string) ($config['base_url'] ?? 'https://generativelanguage.googleapis.com/v1beta'),
                webSearch: (bool) ($config['web_search'] ?? false),
            ),
            default => throw new InvalidArgumentException("Unsupported AI client: {$client}"),
        };
    }
}
