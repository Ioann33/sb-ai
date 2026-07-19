<?php

return [

    'default' => env('AI_CLIENT', 'openai'),

    'translation_client' => env('AI_TRANSLATION_CLIENT', 'openai_translate'),

    'clients' => [
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'web_search' => (bool) env('OPENAI_WEB_SEARCH', false),
        ],

        'openai_translate' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_TRANSLATE_MODEL', 'gpt-4o-mini'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'web_search' => false,
        ],

        'openrouter' => [
            'api_key' => env('OPENROUTER_API_KEY'),
            'model' => env('OPENROUTER_MODEL', 'deepseek/deepseek-r1:free'),
            'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
            'web_search' => (bool) env('OPENROUTER_WEB_SEARCH', false),
        ],

        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-1.5-flash'),
            'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
            'web_search' => (bool) env('GEMINI_WEB_SEARCH', false),
        ],
    ],
];
