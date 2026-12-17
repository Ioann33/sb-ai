# second-brain/ai

AI chat for Laravel over OpenAI and Gemini: one service, provider and model
chosen per call, key rotation with daily token limits per model group, token
usage in every result, and images in messages.

## Install

```bash
composer require second-brain/ai
php artisan migrate
```

```dotenv
AI_CLIENT=openai              # active provider: openai | gemini
OPENAI_API_KEY=sk-...
OPENAI_MODEL=gpt-4o-mini
GEMINI_API_KEY=...
GEMINI_MODEL=gemini-3.5-flash
# OPENAI_BILLING=true         # take keys from ai_provider_keys with rotation and limits
```

All keys are in `config/ai.php` (override them in the application's own
`config/ai.php`). Values set at runtime with `Config::set` — for example from a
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

With `billing` on for a provider, calls take keys from the `ai_provider_keys`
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

## Commands

```bash
php artisan ai:test "Hello"                      # active provider
php artisan ai:test --provider=gemini --model=gemini-3.5-flash
php artisan ai:test --profile=cheap
php artisan ai:test --ping                       # wiring only, no API call
```

## Tests

```bash
composer install
vendor/bin/phpunit
```

Runs on orchestra/testbench with SQLite in memory. For local development
`second-brain/core` is taken from the sibling folder `../sb-core`.
