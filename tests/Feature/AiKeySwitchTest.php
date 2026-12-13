<?php

namespace SecondBrain\AI\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use SecondBrain\AI\DTOs\AiChatResult;
use SecondBrain\AI\Enums\AiProviderKeyAlertReason;
use SecondBrain\AI\Events\AiProviderKeyAlert;
use SecondBrain\AI\Models\AiKeyGroupUsageDaily;
use SecondBrain\AI\Models\AiModel;
use SecondBrain\AI\Models\AiModelGroup;
use SecondBrain\AI\Models\AiProviderKey;
use SecondBrain\AI\Services\AiCurrentKeyUsage;
use SecondBrain\AI\Services\AIService;
use SecondBrain\Core\DTOs\MessageDTO;
use SecondBrain\AI\Tests\TestCase;

class AiKeySwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_limit_moves_the_call_to_the_next_key_without_changing_current(): void
    {
        $group = $this->group(isReserve: true, limit: 1000, reserve: 200);
        $current = $this->key('primary', 'sk-current', priority: 5, current: true);
        $spare = $this->key('spare', 'sk-spare', priority: 1, current: false);
        AiKeyGroupUsageDaily::query()->insert([
            'api_key_id' => $current->id,
            'group_id' => $group->id,
            'usage_date' => now()->utc()->toDateString(),
            'input_tokens' => 900,
            'reserved_tokens' => 0,
            'request_count' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $called = [];

        $reply = $this->usage()->record(
            fn (): AiChatResult => $this->fail('The fallback client should not run while enabled keys exist.'),
            function (AiProviderKey $key) use (&$called): AiChatResult {
                $called[] = $key->label;

                return new AiChatResult('ok', 40);
            },
        )->text;

        $this->assertSame('ok', $reply);
        $this->assertSame(['spare'], $called);
        $this->assertTrue($current->fresh()->is_current);
        $this->assertFalse($spare->fresh()->is_current);
        $this->assertSame(900, $this->usageRow($current, $group)->input_tokens);
        $this->assertSame(40, $this->usageRow($spare, $group)->input_tokens);
        $this->assertSame(0, $this->usageRow($spare, $group)->reserved_tokens);
    }

    public function test_the_last_key_is_still_called_when_every_key_is_past_the_limit(): void
    {
        $group = $this->group(isReserve: true, limit: 1000, reserve: 200);
        $current = $this->key('primary', 'sk-current', priority: 0, current: true);
        $spare = $this->key('spare', 'sk-spare', priority: 1, current: false);

        foreach ([$current, $spare] as $key) {
            AiKeyGroupUsageDaily::query()->insert([
                'api_key_id' => $key->id,
                'group_id' => $group->id,
                'usage_date' => now()->utc()->toDateString(),
                'input_tokens' => 900,
                'reserved_tokens' => 0,
                'request_count' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $called = [];

        $this->usage()->record(
            fn (): AiChatResult => new AiChatResult('fallback', 1),
            function (AiProviderKey $key) use (&$called): AiChatResult {
                $called[] = $key->label;

                return new AiChatResult('ok', 25);
            },
        );

        $this->assertSame(['spare'], $called);
        $this->assertSame(925, $this->usageRow($spare, $group)->input_tokens);
        $this->assertTrue($current->fresh()->is_current);
    }

    public function test_without_reserve_a_full_key_is_skipped(): void
    {
        $group = $this->group(isReserve: false, limit: 100, reserve: 0);
        $current = $this->key('primary', 'sk-current', priority: 0, current: true);
        $spare = $this->key('spare', 'sk-spare', priority: 2, current: false);
        AiKeyGroupUsageDaily::query()->insert([
            'api_key_id' => $current->id,
            'group_id' => $group->id,
            'usage_date' => now()->utc()->toDateString(),
            'input_tokens' => 100,
            'reserved_tokens' => 0,
            'request_count' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $called = [];

        $this->usage()->record(
            fn (): AiChatResult => new AiChatResult('fallback', 1),
            function (AiProviderKey $key) use (&$called): AiChatResult {
                $called[] = $key->label;

                return new AiChatResult('ok', 8);
            },
        );

        $this->assertSame(['spare'], $called);
        $this->assertSame(100, $this->usageRow($current, $group)->input_tokens);
        $this->assertSame(8, $this->usageRow($spare, $group)->input_tokens);
    }

    public function test_api_error_retries_the_next_enabled_key_in_priority_order(): void
    {
        $group = $this->group(isReserve: true, limit: 5000, reserve: 100);
        $current = $this->key('primary', 'sk-current', priority: 9, current: true);
        $this->key('disabled', 'sk-disabled', priority: 0, current: false, enabled: false);
        $next = $this->key('second', 'sk-second', priority: 3, current: false);
        $this->key('third', 'sk-third', priority: 4, current: false);
        $called = [];

        $reply = $this->usage()->record(
            fn (): AiChatResult => new AiChatResult('fallback', 1),
            function (AiProviderKey $key) use (&$called): AiChatResult {
                $called[] = $key->label;

                if ($key->label === 'primary') {
                    throw new RuntimeException('primary down');
                }

                return new AiChatResult('ok', 15);
            },
        )->text;

        $this->assertSame('ok', $reply);
        $this->assertSame(['primary', 'second'], $called);
        $this->assertSame(0, $this->usageRow($current, $group)->input_tokens);
        $this->assertSame(0, $this->usageRow($current, $group)->reserved_tokens);
        $this->assertSame(0, $this->usageRow($current, $group)->request_count);
        $this->assertSame(15, $this->usageRow($next, $group)->input_tokens);
        $this->assertTrue($current->fresh()->is_current);
    }

    public function test_request_fails_when_every_key_errors(): void
    {
        $this->group(isReserve: false);
        $current = $this->key('primary', 'sk-current', priority: 0, current: true);
        $this->key('spare', 'sk-spare', priority: 1, current: false);

        try {
            $this->usage()->record(
                fn (): AiChatResult => new AiChatResult('fallback', 1),
                function (AiProviderKey $key): AiChatResult {
                    throw new RuntimeException($key->label.' down');
                },
            );
            $this->fail('The last provider error should reach the caller.');
        } catch (RuntimeException $exception) {
            $this->assertSame('spare down', $exception->getMessage());
        }

        $this->assertTrue($current->fresh()->is_current);
        $this->assertSame(0, AiKeyGroupUsageDaily::query()->count());
    }

    public function test_billing_off_stays_on_the_fallback_client(): void
    {
        $this->group(isReserve: true);
        $this->key('primary', 'sk-current', priority: 0, current: true);
        $this->key('spare', 'sk-spare', priority: 1, current: false);
        config(['ai.clients.openai.billing' => false]);
        $called = [];

        $reply = $this->usage()->record(
            function () use (&$called): AiChatResult {
                $called[] = 'fallback';

                return new AiChatResult('ok', 5);
            },
            function (AiProviderKey $key) use (&$called): AiChatResult {
                $called[] = $key->label;

                return new AiChatResult('other', 5);
            },
        )->text;

        $this->assertSame('ok', $reply);
        $this->assertSame(['fallback'], $called);
        $this->assertSame(0, AiKeyGroupUsageDaily::query()->count());
    }

    public function test_last_key_past_the_limit_requests_an_alert_and_still_runs(): void
    {
        Event::fake([AiProviderKeyAlert::class]);
        $group = $this->group(isReserve: true, limit: 1000, reserve: 200);
        $key = $this->key('primary', 'sk-current', priority: 0, current: true);
        AiKeyGroupUsageDaily::query()->insert([
            'api_key_id' => $key->id,
            'group_id' => $group->id,
            'usage_date' => now()->utc()->toDateString(),
            'input_tokens' => 900,
            'reserved_tokens' => 0,
            'request_count' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $reply = $this->usage()->record(
            fn (): AiChatResult => new AiChatResult('fallback', 1),
            fn (): AiChatResult => new AiChatResult('ok', 30),
        )->text;

        $this->assertSame('ok', $reply);
        $this->assertSame(930, $this->usageRow($key, $group)->input_tokens);
        $this->assertTrue($key->fresh()->is_current);
        Event::assertDispatched(AiProviderKeyAlert::class, function (AiProviderKeyAlert $event) use ($key, $group): bool {
            return $event->keyId === $key->id
                && $event->reason === AiProviderKeyAlertReason::LIMIT
                && $event->groupCode === $group->code
                && $event->detail === null;
        });
    }

    public function test_a_full_key_with_a_spare_does_not_request_an_alert(): void
    {
        Event::fake([AiProviderKeyAlert::class]);
        $group = $this->group(isReserve: false, limit: 100, reserve: 0);
        $current = $this->key('primary', 'sk-current', priority: 0, current: true);
        $this->key('spare', 'sk-spare', priority: 1, current: false);
        AiKeyGroupUsageDaily::query()->insert([
            'api_key_id' => $current->id,
            'group_id' => $group->id,
            'usage_date' => now()->utc()->toDateString(),
            'input_tokens' => 100,
            'reserved_tokens' => 0,
            'request_count' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->usage()->record(
            fn (): AiChatResult => new AiChatResult('fallback', 1),
            fn (): AiChatResult => new AiChatResult('ok', 8),
        );

        Event::assertNotDispatched(AiProviderKeyAlert::class);
    }

    public function test_last_key_error_requests_an_alert(): void
    {
        Event::fake([AiProviderKeyAlert::class]);
        $group = $this->group(isReserve: true, limit: 5000, reserve: 100);
        $this->key('primary', 'sk-current', priority: 0, current: true);
        $spare = $this->key('spare', 'sk-spare', priority: 1, current: false);

        try {
            $this->usage()->record(
                fn (): AiChatResult => new AiChatResult('fallback', 1),
                function (AiProviderKey $key): AiChatResult {
                    throw new RuntimeException($key->label.' down');
                },
            );
            $this->fail('The last provider error should reach the caller.');
        } catch (RuntimeException $exception) {
            $this->assertSame('spare down', $exception->getMessage());
        }

        Event::assertDispatched(AiProviderKeyAlert::class, function (AiProviderKeyAlert $event) use ($spare, $group): bool {
            return $event->keyId === $spare->id
                && $event->reason === AiProviderKeyAlertReason::ERROR
                && $event->groupCode === $group->code
                && $event->detail === 'spare down';
        });
    }

    public function test_ungrouped_last_key_error_requests_an_alert_without_usage(): void
    {
        Event::fake([AiProviderKeyAlert::class]);
        config([
            'ai.active_client' => 'openai',
            'ai.client.model' => 'gpt-4o-mini',
            'ai.clients.openai.billing' => true,
        ]);
        AiModel::query()->create([
            'provider' => 'openai',
            'model' => 'gpt-4o-mini',
            'group_id' => null,
        ]);
        $key = $this->key('primary', 'sk-current', priority: 0, current: true);

        try {
            $this->usage()->record(
                fn (): AiChatResult => new AiChatResult('fallback', 1),
                fn (): AiChatResult => throw new RuntimeException('down'),
            );
            $this->fail('The last provider error should reach the caller.');
        } catch (RuntimeException) {
        }

        $this->assertSame(0, AiKeyGroupUsageDaily::query()->count());
        Event::assertDispatched(AiProviderKeyAlert::class, function (AiProviderKeyAlert $event) use ($key): bool {
            return $event->keyId === $key->id
                && $event->reason === AiProviderKeyAlertReason::ERROR
                && $event->groupCode === null
                && $event->detail === 'down';
        });
    }

    public function test_service_sends_the_next_key_after_an_api_error(): void
    {
        $group = $this->group(isReserve: true, limit: 5000, reserve: 100);
        $current = $this->key('primary', 'sk-current', priority: 0, current: true);
        $spare = $this->key('spare', 'sk-spare', priority: 1, current: false);

        Http::fake([
            'api.openai.com/*' => Http::sequence()
                ->push(['error' => ['message' => 'bad key']], 401)
                ->push([
                    'choices' => [
                        ['message' => ['content' => 'from spare']],
                    ],
                    'usage' => ['prompt_tokens' => 12],
                ], 200),
        ]);

        $reply = app(AIService::class)->chat([new MessageDTO('user', 'Hi')]);

        $this->assertSame('from spare', $reply);
        $this->assertTrue($current->fresh()->is_current);
        $this->assertSame(0, $this->usageRow($current, $group)->reserved_tokens);
        $this->assertSame(12, $this->usageRow($spare, $group)->input_tokens);

        Http::assertSent(function ($request): bool {
            return $request->hasHeader('Authorization', 'Bearer sk-spare');
        });
    }

    private function usage(): AiCurrentKeyUsage
    {
        return new AiCurrentKeyUsage();
    }

    private function group(bool $isReserve, int $limit = 1000, int $reserve = 200): AiModelGroup
    {
        config([
            'ai.active_client' => 'openai',
            'ai.client.model' => 'gpt-4o-mini',
            'ai.client.base_url' => 'https://api.openai.com/v1',
            'ai.client.web_search' => false,
            'ai.clients.openai.billing' => true,
            'ai.clients.openai.model' => 'gpt-4o-mini',
            'ai.clients.openai.base_url' => 'https://api.openai.com/v1',
            'ai.clients.openai.web_search' => false,
        ]);

        $group = AiModelGroup::query()->create([
            'provider' => 'openai',
            'code' => 'openai_mini',
            'daily_input_token_limit' => $limit,
            'is_reserve' => $isReserve,
            'reserve_input_tokens' => $reserve,
        ]);

        AiModel::query()->create([
            'provider' => 'openai',
            'model' => 'gpt-4o-mini',
            'group_id' => $group->id,
        ]);

        return $group;
    }

    private function key(string $label, string $apiKey, int $priority, bool $current, bool $enabled = true): AiProviderKey
    {
        return AiProviderKey::query()->create([
            'provider' => 'openai',
            'label' => $label,
            'api_key' => $apiKey,
            'priority' => $priority,
            'is_enabled' => $enabled,
            'is_current' => $current,
        ]);
    }

    private function usageRow(AiProviderKey $key, AiModelGroup $group): AiKeyGroupUsageDaily
    {
        return AiKeyGroupUsageDaily::query()
            ->forKeyGroupOnDate($key->id, $group->id, now()->utc()->toDateString())
            ->firstOrFail();
    }
}
