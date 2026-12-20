# second-brain/ai

AI chat for Laravel over OpenAI and Gemini: one service, provider and model
chosen per call, key rotation with daily token limits per model group, token
usage in every result, and images in messages.

## Install

```bash
composer require second-brain/ai
php artisan migrate
php artisan vendor:publish --tag=ai-config   # config/ai.php: profiles and catalog, with examples
```

```dotenv
AI_CLIENT=openai              # provider for calls without a profile: openai | gemini
OPENAI_MODEL=gpt-4o-mini      # model for calls and profiles that name none
GEMINI_MODEL=gemini-3.5-flash
# OPENAI_BILLING=false        # keys from OPENAI_API_KEY instead of the table
# OPENAI_API_KEY=sk-...
```

Keys come from the `ai_provider_keys` table, filled from `ai.catalog` by
`php artisan ai:catalog`. The package ships no keys: a call with none fails
with "No OpenAI API key" (or Gemini).

The published `config/ai.php` holds only what an application fills in
(profiles, catalog); the rest comes from the package's `config/ai.php`, and any
of its keys can be overridden by adding it there. Values set at runtime with `Config::set` — for example from a
settings table — override the defaults.

## Calling

```php
use SecondBrain\AI\Services\AIService;
use SecondBrain\Core\DTOs\ImageDTO;
use SecondBrain\Core\DTOs\MessageDTO;

$ai = app(AIService::class);

$ai->chat([new MessageDTO('user', 'Hi')], 'You are brief.');     // active provider and its model
$ai->using('gemini')->chat($messages);                            // another provider, its model
$ai->using('openai', 'gpt-4.1')->chat($messages);                 // provider and model
$ai->profile('cheap')->chat($messages);                           // config('ai.profiles.cheap')

$result = $ai->profile('cheap')->chatWithUsage($messages);
$result->text; $result->inputTokens; $result->outputTokens; $result->provider; $result->model;

$ai->chat([new MessageDTO('user', 'What is on the photo?', images: [
    ImageDTO::fromBinary($bytes, 'image/jpeg'),
])]);
```

`using()` and `profile()` return a copy; the shared service keeps calling the
active provider. Pass `responseFormat: ['type' => 'json_object']` for JSON replies.

Profiles keep model choice out of the code:

```php
'profiles' => [
    'cheap' => ['provider' => 'gemini', 'model' => 'gemini-3.5-flash'],
    'strong' => ['provider' => 'openai', 'model' => 'gpt-4.1'],
],
```

## Keys, rotation and daily limits

With `billing` on for a provider (the default), calls take keys from the `ai_provider_keys`
table (api_key stored encrypted) instead of the config key:

- keys of the call's provider are tried in order: current key first, then by priority (lower first);
- a model belongs to a group (`ai_models` → `ai_model_groups`); each group has a
  daily input-token limit per key, counted in `ai_key_group_usage_daily`;
- a key at its group's limit is skipped; a key that fails is skipped; the last
  key is always tried;
- reserve groups hold `reserve_input_tokens` before the call and settle the
  real count after it;
- when the last key is past the limit or fails, `AiProviderKeyAlert` is
  dispatched (key id, reason `limit`/`error`, group code, detail) — listen to it
  to notify someone.

With `billing` off, or no enabled keys for the provider, the call uses
`ai.clients.{provider}.api_key` without rotation or limits. Limits count input
tokens; output tokens are reported in the result only.

The tables are filled from `ai.catalog` in the application's `config/ai.php`:

```php
'catalog' => [
    'gemini' => [
        'keys' => ['main' => 'AIza...', 'spare' => 'AIza...'],   // in this order, the first is current
        'groups' => [
            'flash' => ['limit' => 1_000_000, 'models' => ['gemini-3.5-flash']],
        ],
        'models' => ['gemini-2.5-flash'],        // no group: no limits, keys change on errors only
    ],
],
```

```bash
php artisan ai:catalog
```

Run it again after a change: the order of keys, group limits and the group of
each model follow the catalog. A key is known by its name (the `label`): a new
value under the same name replaces it in the same row (today's usage counted
for the old value stays on it). A name taken
out of the catalog is disabled, not deleted; put it back to enable it again.

## Fallback to another provider

A profile may name fallback profiles, tried in this order when it cannot answer:

```php
'profiles' => [
    'chat' => ['provider' => 'gemini', 'model' => 'gemini-3.5-flash', 'fallback' => ['chat_openai']],
    'chat_openai' => ['provider' => 'openai', 'model' => 'gpt-4o-mini'],
],
```

```dotenv
AI_FAILOVER_ERRORS_TO_PAUSE=1   # errors in a row that pause a provider
AI_FAILOVER_PAUSE_MINUTES=30
```

For a call through such a profile:

- every key of the provider at its limit: the call goes to the next profile
  without calling the provider (no key is forced past its limit);
- an error (all its keys failed): the same call goes on to the next profile;
  after `errors_to_pause` errors in a row the provider is paused (cache) and
  its calls go straight on, without waiting for it to fail again;
  `AiProviderPaused` is dispatched once per pause;
- every call starts from the first profile again, so a provider answers again
  as soon as its limits reset or its pause ends;
- each profile is tried once, even when fallbacks point back at each other;
- when none can answer, `AiProvidersExhausted` is dispatched (on every such
  call: a listener that notifies someone should throttle itself) and
  `AiProvidersUnavailable` is thrown, with why each profile failed.

`$result->provider` and `$result->model` name the one that answered. Without
`fallback` a call behaves as before: the last key is tried even past its limit.

## Commands

```bash
php artisan ai:test "Hello"                      # active provider
php artisan ai:test --provider=gemini --model=gemini-3.5-flash
php artisan ai:test --profile=cheap
php artisan ai:test --ping                       # wiring only, no API call
php artisan ai:catalog                           # write ai.catalog to the database
```

## Tests

```bash
composer install
vendor/bin/phpunit
```

Runs on orchestra/testbench with SQLite in memory. For local development
`second-brain/core` is taken from the sibling folder `../sb-core`.
