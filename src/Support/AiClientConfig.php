<?php

namespace SecondBrain\AI\Support;

final class AiClientConfig
{
    public static function activeProvider(): string
    {
        return (string) config('ai.active_client', 'openai');
    }

    public static function for(string $provider): array
    {
        $config = (array) config("ai.clients.{$provider}", []);

        if ($provider === self::activeProvider()) {
            $config = array_merge($config, (array) config('ai.client', []));
        }

        return $config;
    }

    public static function model(string $provider): string
    {
        return (string) (self::for($provider)['model'] ?? '');
    }
}
