<?php

return [
    'default' => env('AI_CLIENT', 'openai'),

    'clients' => [
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'web_search' => (bool) env('OPENAI_WEB_SEARCH', false),
        ],

        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-1.5-flash'),
            'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
            'web_search' => (bool) env('GEMINI_WEB_SEARCH', false),
        ],
    ],
];
