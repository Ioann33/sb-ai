<?php

// What this application sets. Everything else (providers, failover) comes from the
// sb-ai package config: add a key here only to override it.

return [
    /*
    |--------------------------------------------------------------------------
    | Profiles
    |--------------------------------------------------------------------------
    |
    | A name for a task: $ai->profile('assistant')->chat(...). The code says
    | what the call is for, this file says who answers it.
    |
    | provider  required: openai | gemini
    | model     optional: without it, the provider's model (OPENAI_MODEL / GEMINI_MODEL)
    | fallback  optional: a profile or a list of them, tried in this order when
    |           this one cannot answer (every key at its limit, an error, or
    |           the provider paused after errors)
    |
    */
    'profiles' => [
        // 'assistant' => [
        //     'provider' => 'gemini',
        //     'model' => 'gemini-3.5-flash',
        //     'fallback' => ['assistant_openai'],
        // ],
        // 'assistant_openai' => ['provider' => 'openai', 'model' => 'gpt-4o-mini'],
        //
        // 'summary' => ['provider' => 'gemini', 'model' => 'gemini-3.5-flash-lite', 'fallback' => 'assistant_openai'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Catalog
    |--------------------------------------------------------------------------
    |
    | Keys, model groups and models, written to the database by
    | `php artisan ai:catalog`: run it again after every change here.
    | A provider with billing off (OPENAI_BILLING / GEMINI_BILLING=false) skips
    | the table and uses OPENAI_API_KEY / GEMINI_API_KEY instead.
    |
    | keys    name => key, tried in this order, the first is the current one;
    |         the name is how the key is known: a new value under the same name
    |         replaces it; a name taken out is disabled (kept for its usage history)
    | groups  a daily input-token limit for each key, shared by the group's
    |         models; a key past it is skipped until the next day (UTC)
    | models  without a group, so without limits: keys change on errors only
    |
    */
    'catalog' => [
        'gemini' => [
            'keys' => [
                // 'main' => 'AIza...',
                // 'spare' => 'AIza...',
            ],
            'groups' => [
                // 'flash' => ['limit' => 1_000_000, 'models' => ['gemini-3.5-flash', 'gemini-3.5-flash-lite']],
            ],
            'models' => [
                // 'gemini-2.5-flash',
            ],
        ],
        'openai' => [
            'keys' => [
                // 'main' => 'sk-...',
            ],
            'groups' => [
                // 'mini' => ['limit' => 2_000_000, 'models' => ['gpt-4o-mini']],
            ],
            'models' => [
                // 'gpt-4.1',
            ],
        ],
    ],
];
