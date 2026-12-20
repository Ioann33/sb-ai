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
    | A name for a task, so the code says what the call is for and the config
    | says who answers it: $ai->profile('assistant')->chat(...).
    |
    | provider  required: a key of 'clients' above (its API key, URL and keys
    |           rotation come from there)
    | model     optional: without it the provider's model above is used
    | fallback  optional: a profile name or a list of them, tried in this
    |           order when this one cannot answer (every key at its limit,
    |           an error, or the provider paused); see 'failover' below
    |
    | 'profiles' => [
    |     // the main task: Gemini first, then OpenAI, then a second OpenAI model
    |     'assistant' => [
    |         'provider' => 'gemini',
    |         'model' => 'gemini-3.5-flash',
    |         'fallback' => ['assistant_openai', 'assistant_openai_mini'],
    |     ],
    |     'assistant_openai' => ['provider' => 'openai', 'model' => 'gpt-4.1'],
    |     'assistant_openai_mini' => ['provider' => 'openai', 'model' => 'gpt-4o-mini'],
    |
    |     // a background task on the cheapest model, one fallback
    |     'summary' => [
    |         'provider' => 'gemini',
    |         'model' => 'gemini-3.5-flash-lite',
    |         'fallback' => 'assistant_openai_mini',
    |     ],
    |
    |     // no model, no fallback: the provider's own model, as before
    |     'quick' => ['provider' => 'openai'],
    | ],
    |
    | A fallback is an ordinary profile: it can be called by itself, and
    | several profiles can share it.
    |
    */
    'profiles' => [],

    /*
    |--------------------------------------------------------------------------
    | Catalog
    |--------------------------------------------------------------------------
    |
    | Keys, model groups and models for providers with billing on, written to
    | the database by `php artisan ai:catalog` (run it again after a change).
    |
    | keys    name => key, tried in this order, the first is the current one;
    |         a new value under the same name replaces the key; a name taken
    |         out is disabled (kept in the table for its usage history)
    | groups  a daily input-token limit per key, shared by the group's models
    | models  without a group, so without limits: keys change on errors only
    |
    | 'catalog' => [
    |     'gemini' => [
    |         'keys' => ['main' => 'AIza...', 'spare' => 'AIza...'],
    |         'groups' => [
    |             'flash' => ['limit' => 1_000_000, 'models' => ['gemini-3.5-flash']],
    |         ],
    |         'models' => ['gemini-2.5-flash'],
    |     ],
    | ],
    |
    */
    'catalog' => [],

    /*
    |--------------------------------------------------------------------------
    | Failover
    |--------------------------------------------------------------------------
    |
    | For calls through a profile with a fallback: after this many errors in
    | a row a provider is paused for these minutes, and its calls go straight
    | to the fallback instead of waiting for it to fail again.
    |
    */
    'failover' => [
        'errors_to_pause' => (int) env('AI_FAILOVER_ERRORS_TO_PAUSE', 1),
        'pause_minutes' => (int) env('AI_FAILOVER_PAUSE_MINUTES', 30),
    ],
];
