<?php

use SecondBrain\AI\Settings\AiClientCatalog;

$catalog = AiClientCatalog::clients();

return [
    /*
    |--------------------------------------------------------------------------
    | Active provider
    |--------------------------------------------------------------------------
    |
    | Calls without using()/profile() go here, with the provider's model.
    |
    */
    'active_client' => env('AI_CLIENT', 'openai'),

    /*
    |--------------------------------------------------------------------------
    | Providers
    |--------------------------------------------------------------------------
    |
    | billing: on — keys come from the ai_provider_keys table with rotation
    | and daily limits per model group; off (or no keys in the table) — the
    | call uses api_key below. Values set at runtime (e.g. from a settings
    | table via Config::set) override these defaults.
    |
    */
    'clients' => [
        'openai' => [
            'api_key' => env('OPENAI_API_KEY', $catalog['openai']['api_key']),
            'model' => env('OPENAI_MODEL', $catalog['openai']['model_default']),
            'base_url' => env('OPENAI_BASE_URL', $catalog['openai']['base_url_default']),
            'web_search' => (bool) env('OPENAI_WEB_SEARCH', $catalog['openai']['web_search_default']),
            'billing' => (bool) env('OPENAI_BILLING', false),
        ],
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY', $catalog['gemini']['api_key']),
            'model' => env('GEMINI_MODEL', $catalog['gemini']['model_default']),
            'base_url' => env('GEMINI_BASE_URL', $catalog['gemini']['base_url_default']),
            'web_search' => (bool) env('GEMINI_WEB_SEARCH', $catalog['gemini']['web_search_default']),
            'billing' => (bool) env('GEMINI_BILLING', false),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Profiles
    |--------------------------------------------------------------------------
    |
    | Named provider + model pairs: $ai->profile('cheap')->chat(...).
    | Without a model the provider's model above is used.
    |
    | 'cheap' => ['provider' => 'gemini', 'model' => 'gemini-3.5-flash'],
    |
    */
    'profiles' => [],
];
