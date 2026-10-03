<?php

namespace SecondBrain\AI\Tests\Feature;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use SecondBrain\AI\Contracts\AIClientInterface;
use SecondBrain\AI\DTOs\AiChatResult;
use SecondBrain\AI\Models\AiKeyGroupUsageDaily;
use SecondBrain\AI\Models\AiModel;
use SecondBrain\AI\Models\AiModelGroup;
use SecondBrain\AI\Models\AiProviderKey;
use SecondBrain\AI\Services\AiCurrentKeyUsage;
use SecondBrain\AI\Services\AIService;
use SecondBrain\Core\DTOs\MessageDTO;
use Tests\TestCase;
use Throwable;

class AiCurrentKeyUsageTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_billing_off_does_not_record_usage(): void
    {
        $this->catalog(isReserve: true);
        config(['ai.clients.openai.billing' => false]);

        $reply = $this->service(inputTokens: 40)->chat([new MessageDTO('user', 'Hi')]);

        $this->assertSame('ok', $reply);
        $this->assertSame(0, AiKeyGroupUsageDaily::query()->count());
    }

    public function test_ungrouped_model_does_not_record_usage(): void
    {
        $this->catalog(isReserve: true, grouped: false);

        $reply = $this->service(inputTokens: 40)->chat([new MessageDTO('user', 'Hi')]);

        $this->assertSame('ok', $reply);
        $this->assertSame(0, AiKeyGroupUsageDaily::query()->count());
    }

    public function test_success_without_reserve_records_actual_tokens(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-03 02:30:00', 'Europe/Kyiv'));
        ['key' => $key, 'group' => $group] = $this->catalog(isReserve: false);
        $probe = $this->probe();

        $reply = $this->service(inputTokens: 80, probe: $probe)->chat([new MessageDTO('user', 'Hi')]);

        $this->assertSame('ok', $reply);
        $this->assertNull($probe->reserved);
        $usage = $this->usage($key, $group);
        $this->assertSame('2026-10-02', $usage->usage_date->toDateString());
        $this->assertSame(80, $usage->input_tokens);
        $this->assertSame(0, $usage->reserved_tokens);
        $this->assertSame(1, $usage->request_count);
    }

    public function test_success_holds_reserve_then_records_actual_tokens(): void
    {
        ['key' => $key, 'group' => $group] = $this->catalog(isReserve: true, reserve: 200);
        $probe = $this->probe();

        $this->service(inputTokens: 80, probe: $probe, keyId: $key->id)->chat([new MessageDTO('user', 'Hi')]);

        $this->assertSame(200, $probe->reserved);
        $usage = $this->usage($key, $group);
        $this->assertSame(80, $usage->input_tokens);
        $this->assertSame(0, $usage->reserved_tokens);
        $this->assertSame(1, $usage->request_count);
    }

    public function test_failed_call_releases_reserve_without_adding_tokens(): void
    {
        ['key' => $key, 'group' => $group] = $this->catalog(isReserve: true, reserve: 200);
        $probe = $this->probe();

        try {
            $this->service(
                inputTokens: 80,
                probe: $probe,
                keyId: $key->id,
                error: new RuntimeException('provider down'),
            )->chat([new MessageDTO('user', 'Hi')]);
            $this->fail('The provider error should reach the caller.');
        } catch (RuntimeException $exception) {
            $this->assertSame('provider down', $exception->getMessage());
        }

        $this->assertSame(200, $probe->reserved);
        $usage = $this->usage($key, $group);
        $this->assertSame(0, $usage->input_tokens);
        $this->assertSame(0, $usage->reserved_tokens);
        $this->assertSame(0, $usage->request_count);
    }

    public function test_call_still_runs_when_reserve_does_not_fit(): void
    {
        ['key' => $key, 'group' => $group] = $this->catalog(isReserve: true, limit: 1000, reserve: 200);
        AiKeyGroupUsageDaily::query()->create([
            'api_key_id' => $key->id,
            'group_id' => $group->id,
            'usage_date' => now()->utc()->toDateString(),
            'input_tokens' => 900,
            'reserved_tokens' => 0,
            'request_count' => 4,
        ]);
        $probe = $this->probe();

        $reply = $this->service(inputTokens: 50, probe: $probe, keyId: $key->id)->chat([new MessageDTO('user', 'Hi')]);

        $this->assertSame('ok', $reply);
        $this->assertSame(0, $probe->reserved);
        $usage = $this->usage($key, $group);
        $this->assertSame(950, $usage->input_tokens);
        $this->assertSame(0, $usage->reserved_tokens);
        $this->assertSame(5, $usage->request_count);
    }

    public function test_missing_input_tokens_still_count_the_request_and_release_reserve(): void
    {
        ['key' => $key, 'group' => $group] = $this->catalog(isReserve: true, reserve: 200);

        $this->service(inputTokens: null, keyId: $key->id)->chat([new MessageDTO('user', 'Hi')]);

        $usage = $this->usage($key, $group);
        $this->assertSame(0, $usage->input_tokens);
        $this->assertSame(0, $usage->reserved_tokens);
        $this->assertSame(1, $usage->request_count);
    }

    public function test_usage_is_recorded_on_the_current_key_only(): void
    {
        ['key' => $current, 'group' => $group] = $this->catalog(isReserve: false);
        $other = AiProviderKey::query()->create([
            'provider' => 'openai',
            'label' => 'spare',
            'api_key' => 'sk-spare',
            'priority' => 1,
            'is_enabled' => true,
            'is_current' => false,
        ]);

        $this->service(inputTokens: 15)->chat([new MessageDTO('user', 'Hi')]);
        $this->service(inputTokens: 10)->chat([new MessageDTO('user', 'Hi')]);

        $usage = $this->usage($current, $group);
        $this->assertSame(25, $usage->input_tokens);
        $this->assertSame(2, $usage->request_count);
        $this->assertNull(
            AiKeyGroupUsageDaily::query()->forProviderKey($other->id)->first(),
        );
    }

    private function service(
        ?int $inputTokens,
        ?object $probe = null,
        ?int $keyId = null,
        ?Throwable $error = null,
    ): AIService {
        return new AIService(
            $this->client($inputTokens, $probe ?? $this->probe(), $keyId, $error),
            new AiCurrentKeyUsage(),
        );
    }

    private function client(?int $inputTokens, object $probe, ?int $keyId, ?Throwable $error): AIClientInterface
    {
        return new class($inputTokens, $probe, $keyId, $error) implements AIClientInterface
        {
            public function __construct(
                private ?int $inputTokens,
                private object $probe,
                private ?int $keyId,
                private ?Throwable $error,
            ) {}

            public function chat(array $messages, ?string $systemPrompt = null, ?array $responseFormat = null): AiChatResult
            {
                $reserved = AiKeyGroupUsageDaily::query();

                if ($this->keyId !== null) {
                    $reserved->forProviderKey($this->keyId);
                }

                $raw = $reserved->value('reserved_tokens');
                $this->probe->reserved = $raw === null ? null : (int) $raw;

                if ($this->error !== null) {
                    throw $this->error;
                }

                return new AiChatResult('ok', $this->inputTokens);
            }
        };
    }

    private function probe(): object
    {
        return new class
        {
            public ?int $reserved = null;
        };
    }

    private function catalog(bool $isReserve, bool $grouped = true, int $limit = 1000, int $reserve = 200): array
    {
        config([
            'ai.active_client' => 'openai',
            'ai.client.model' => 'gpt-4o-mini',
            'ai.clients.openai.billing' => true,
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
            'group_id' => $grouped ? $group->id : null,
        ]);

        $key = AiProviderKey::query()->create([
            'provider' => 'openai',
            'label' => 'primary',
            'api_key' => 'sk-test',
            'priority' => 0,
            'is_enabled' => true,
            'is_current' => true,
        ]);

        return ['key' => $key, 'group' => $group];
    }

    private function usage(AiProviderKey $key, AiModelGroup $group): AiKeyGroupUsageDaily
    {
        return AiKeyGroupUsageDaily::query()
            ->forKeyGroupOnDate($key->id, $group->id, now()->utc()->toDateString())
            ->firstOrFail();
    }
}
