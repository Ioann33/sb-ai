<?php

namespace SecondBrain\AI\Settings;

final class AiModelOptions
{
    public static function forClient(string $client): array
    {
        return match ($client) {
            'openai' => self::openAi(),
            'gemini' => self::gemini(),
            'openrouter' => self::openRouter(),
            default => [],
        };
    }

    public static function openAi(): array
    {
        return self::options([
            'gpt-4o-mini',
            'gpt-5.4-mini',
            'gpt-5.5',
            'gpt-5.5-pro',
            'gpt-5.6-terra',
            'gpt-5.6-luna',
            'gpt-5.6-sol',
            'gpt-6-sol',
            'gpt-6-astra'
        ]);
    }

    public static function gemini(): array
    {
        return self::options([
            'gemini-3.5-flash',
            'gemini-3.1-pro-preview',
            'gemini-3.1-flash-lite',
            'gemini-2.5-pro',
            'gemini-2.5-flash',
        ]);
    }

    public static function openRouter(): array
    {
        return self::options([
            'openai/gpt-5.5',
            'openai/gpt-5.5-pro',
            'google/gemini-2.5-pro',
            'google/gemini-2.5-flash',
            'anthropic/claude-sonnet-4',
            'anthropic/claude-opus-4',
            'x-ai/grok-4.5',
            'deepseek/deepseek-v3',
            'deepseek/deepseek-r1',
            'qwen/qwen3-235b',
            'qwen/qwen3-coder',
            'meta-llama/llama-4-maverick',
            'meta-llama/llama-4-scout',
            'deepseek/deepseek-r1:free',
            'deepseek/deepseek-chat:free',
            'qwen/qwen3:free',
            'meta-llama/llama-3.3-70b:free',
            'mistralai/mistral-small:free',
        ]);
    }

    private static function options(array $models): array
    {
        return array_combine($models, $models);
    }
}
