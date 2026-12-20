<?php

namespace SecondBrain\AI\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use SecondBrain\AI\Enums\AiProviderKeyAlertReason;
use SecondBrain\AI\Events\AiProviderKeyAlert;
use SecondBrain\AI\Events\AiProviderPaused;
use SecondBrain\AI\Events\AiProvidersExhausted;
use SecondBrain\AI\Exceptions\AiProvidersUnavailable;
use SecondBrain\AI\Models\AiKeyGroupUsageDaily;
use SecondBrain\AI\Models\AiModel;
use SecondBrain\AI\Models\AiModelGroup;
use SecondBrain\AI\Models\AiProviderKey;
use SecondBrain\AI\Services\AIService;
use SecondBrain\AI\Tests\TestCase;
use SecondBrain\Core\DTOs\MessageDTO;

class AiFailoverTest extends TestCase
{
    use RefreshDatabase;

    private const GEMINI = 'generativelanguage.googleapis.com/*';
    private const OPENAI = 'api.openai.com/*';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ai.active_client' => 'gemini',
            'ai.clients.gemini' => ['api_key' => 'g-key', 'model' => 'gemini-x', 'base_url' => 'https://generativelanguage.googleapis.com/v1beta', 'web_search' => false, 'billing' => false],
            'ai.clients.openai' => ['api_key' => 'o-key', 'model' => 'gpt-x', 'base_url' => 'https://api.openai.com/v1', 'web_search' => false, 'billing' => false],
            'ai.profiles' => [
                'main' => ['provider' => 'gemini', 'fallback' => 'spare'],
                'spare' => ['provider' => 'openai'],
            ],
            'ai.failover' => ['errors_to_pause' => 2, 'pause_minutes' => 30],
        ]);
        Event::fake([AiProviderPaused::class, AiProvidersExhausted::class, AiProviderKeyAlert::class]);
    }

    public function test_the_fallback_answers_when_the_provider_fails(): void
    {
        Http::fake([self::GEMINI => Http::response('down', 500), self::OPENAI => $this->openai('from openai')]);

        $result = $this->main()->chatWithUsage($this->ask());

        $this->assertSame('from openai', $result->text);
        $this->assertSame('openai', $result->provider);
        $this->assertSame('gpt-x', $result->model);
        Event::assertNotDispatched(AiProviderPaused::class);
    }

    public function test_errors_in_a_row_pause_the_provider_and_its_calls_go_straight_to_the_fallback(): void
    {
        Http::fake([self::GEMINI => Http::response('down', 500), self::OPENAI => $this->openai('from openai')]);

        foreach (range(1, 3) as $ignored) {
            $this->assertSame('from openai', $this->main()->chat($this->ask()));
        }

        $this->assertSame(2, $this->sentTo('generativelanguage.googleapis.com'));
        Event::assertDispatched(AiProviderPaused::class, fn (AiProviderPaused $e): bool => $e->provider === 'gemini' && $e->minutes === 30);
    }

    public function test_after_the_pause_the_provider_answers_again(): void
    {
        Http::fake([
            self::GEMINI => Http::sequence()->push('down', 500)->push('down', 500)->push($this->geminiBody('from gemini')),
            self::OPENAI => $this->openai('from openai'),
        ]);
        $this->main()->chat($this->ask());
        $this->main()->chat($this->ask());

        $this->travel(29)->minutes();
        $this->assertSame('from openai', $this->main()->chat($this->ask()));

        $this->travel(2)->minutes();
        $this->assertSame('from gemini', $this->main()->chat($this->ask()));
    }

    public function test_a_success_between_errors_keeps_the_provider_on(): void
    {
        Http::fake([
            self::GEMINI => Http::sequence()->push('down', 500)->push($this->geminiBody('from gemini'))->push('down', 500),
            self::OPENAI => $this->openai('from openai'),
        ]);

        foreach (range(1, 3) as $ignored) {
            $this->main()->chat($this->ask());
        }

        Event::assertNotDispatched(AiProviderPaused::class);
    }

    public function test_every_key_at_its_limit_sends_the_call_to_the_fallback_without_calling_the_provider(): void
    {
        config(['ai.clients.gemini.billing' => true]);
        $group = AiModelGroup::query()->create(['provider' => 'gemini', 'code' => 'flash', 'daily_input_token_limit' => 1000, 'is_reserve' => false, 'reserve_input_tokens' => 0]);
        AiModel::query()->create(['provider' => 'gemini', 'model' => 'gemini-x', 'group_id' => $group->id]);
        $key = AiProviderKey::query()->create(['provider' => 'gemini', 'label' => 'only', 'api_key' => 'g-key', 'priority' => 0, 'is_current' => true, 'is_enabled' => true]);
        AiKeyGroupUsageDaily::query()->insert([
            'api_key_id' => $key->id, 'group_id' => $group->id, 'usage_date' => now()->utc()->toDateString(),
            'input_tokens' => 1000, 'reserved_tokens' => 0, 'request_count' => 5, 'created_at' => now(), 'updated_at' => now(),
        ]);
        Http::fake([self::GEMINI => $this->gemini('from gemini'), self::OPENAI => $this->openai('from openai')]);

        $this->assertSame('from openai', $this->main()->chat($this->ask()));
        $this->assertSame(0, $this->sentTo('generativelanguage.googleapis.com'));
        Event::assertDispatched(AiProviderKeyAlert::class, fn (AiProviderKeyAlert $e): bool => $e->reason === AiProviderKeyAlertReason::LIMIT);
        Event::assertNotDispatched(AiProviderPaused::class);
    }

    public function test_fallbacks_are_tried_in_their_order(): void
    {
        config(['ai.profiles' => [
            'main' => ['provider' => 'gemini', 'fallback' => ['spare', 'last']],
            'spare' => ['provider' => 'openai', 'model' => 'gpt-a'],
            'last' => ['provider' => 'openai', 'model' => 'gpt-b'],
        ]]);
        Http::fake([
            self::GEMINI => Http::response('down', 500),
            self::OPENAI => Http::sequence()->push('down', 500)->push(['choices' => [['message' => ['content' => 'from the last']]]]),
        ]);

        $result = $this->main()->chatWithUsage($this->ask());

        $this->assertSame('from the last', $result->text);
        $this->assertSame('gpt-b', $result->model);
    }

    public function test_with_no_provider_left_the_call_fails_and_says_why(): void
    {
        config(['ai.profiles.spare.fallback' => 'main']); // pointing back: each is still tried once
        Http::fake([self::GEMINI => Http::response('down', 500), self::OPENAI => Http::response('down', 503)]);

        try {
            $this->main()->chat($this->ask());
            $this->fail('No provider could answer, the call must fail.');
        } catch (AiProvidersUnavailable $e) {
            $this->assertSame('main', $e->profile);
            $this->assertSame(['main', 'spare'], array_keys($e->attempts));
            $this->assertFalse($e->onlyLimits());
        }

        $this->assertSame(1, $this->sentTo('generativelanguage.googleapis.com'));
        $this->assertSame(1, $this->sentTo('api.openai.com'));
        Event::assertDispatched(AiProvidersExhausted::class, fn (AiProvidersExhausted $e): bool => $e->profile === 'main');
    }

    public function test_it_tells_when_every_provider_is_only_at_its_limit(): void
    {
        $this->assertTrue((new AiProvidersUnavailable('main', ['main' => 'limit', 'spare' => 'limit']))->onlyLimits());
        $this->assertFalse((new AiProvidersUnavailable('main', ['main' => 'limit', 'spare' => 'paused']))->onlyLimits());
    }

    public function test_a_profile_without_a_fallback_fails_as_before(): void
    {
        config(['ai.profiles.solo' => ['provider' => 'gemini']]);
        Http::fake([self::GEMINI => Http::response('down', 500)]);

        $this->expectExceptionMessage('Gemini request failed');

        app(AIService::class)->profile('solo')->chat($this->ask());
    }

    private function main(): AIService
    {
        return app(AIService::class)->profile('main');
    }

    private function ask(): array
    {
        return [new MessageDTO('user', 'Hello')];
    }

    private function openai(string $text): mixed
    {
        return Http::response(['choices' => [['message' => ['content' => $text]]], 'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5]]);
    }

    private function gemini(string $text): mixed
    {
        return Http::response($this->geminiBody($text));
    }

    private function geminiBody(string $text): array
    {
        return ['candidates' => [['content' => ['parts' => [['text' => $text]]]]], 'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 5]];
    }

    private function sentTo(string $host): int
    {
        return Http::recorded(fn (Request $request): bool => str_contains($request->url(), $host))->count();
    }
}
