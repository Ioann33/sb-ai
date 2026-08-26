<?php

namespace SecondBrain\AI\Settings;

final class AiClientCatalog
{
    public static function defaultClientOptions(): array
    {
        return [
            'openai' => 'OpenAI',
            'gemini' => 'Gemini',
            'openrouter' => 'OpenRouter',
        ];
    }

    public static function clients(): array
    {
        return [
            'openai' => [
                'label' => 'OpenAI',
                'api_key' => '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',
                'model_default' => 'gpt-4o-mini',
                'base_url_default' => 'https://api.openai.com/v1',
                'web_search_default' => false,
            ],
            'gemini' => [
                'label' => 'Gemini',
                'api_key' => 'AQ.Ab8RN6IyueJk6-jgZlGPa-6rd3mXuX5DtKRmCWcRcvSO6StI3w',
                'model_default' => 'gemini-3.5-flash',
                'base_url_default' => 'https://generativelanguage.googleapis.com/v1beta',
                'web_search_default' => false,
            ],
            'openrouter' => [
                'label' => 'OpenRouter',
                'api_key' => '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',
                'model_default' => 'deepseek/deepseek-r1',
                'base_url_default' => 'https://openrouter.ai/api/v1',
                'web_search_default' => true,
            ],
        ];
    }
}
