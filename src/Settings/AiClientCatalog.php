<?php

namespace SecondBrain\AI\Settings;

final class AiClientCatalog
{
    public static function defaultClientOptions(): array
    {
        return [
            'openai' => 'OpenAI',
            'gemini' => 'Gemini',
        ];
    }

    public static function clients(): array
    {
        return [
            'openai' => [
                'label' => 'OpenAI',
                'model_default' => 'gpt-4o-mini',
                'base_url_default' => 'https://api.openai.com/v1',
                'web_search_default' => false,
            ],
            'gemini' => [
                'label' => 'Gemini',
                'model_default' => 'gemini-3.5-flash',
                'base_url_default' => 'https://generativelanguage.googleapis.com/v1beta',
                'web_search_default' => false,
            ],
        ];
    }
}
