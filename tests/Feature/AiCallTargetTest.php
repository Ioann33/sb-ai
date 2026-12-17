<?php

namespace SecondBrain\AI\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use SecondBrain\AI\Models\AiKeyGroupUsageDaily;
use SecondBrain\AI\Models\AiModel;
use SecondBrain\AI\Models\AiModelGroup;
use SecondBrain\AI\Models\AiProviderKey;
use SecondBrain\AI\Services\AIService;
use SecondBrain\AI\Tests\TestCase;
use SecondBrain\Core\DTOs\MessageDTO;

class AiCallTargetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ai.active_client' => 'gemini',
            'ai.clients.gemini.billing' => true,
            'ai.clients.gemini.api_key' => 'gemini-config-key',
            'ai.clients.openai.billing' => true,
            'ai.clients.openai.model' => 'gpt-4o-mini',
            'ai.clients.openai.api_key' => 'sk-config',
            'ai.clients.openai.web_search' => false,
        ]);
    }

    public function test_using_calls_that_provider_with_its_keys_and_counts_the_model_group(): void
    {
        $miniGroup = $this->group('openai', 'gpt-4o-mini', 'openai_mini');
        $bigGroup = $this->group('openai', 'gpt-4.1', 'openai_big');
        $openaiKey = $this->key('openai', 'sk-table');
        $geminiKey = $this->key('gemini', 'gemini-table');
        $this->fakeOpenAi('hi from openai', 12);

        $reply = app(AIService::class)->using('openai', 'gpt-4.1')->chat([new MessageDTO('user', 'Hi')]);

        $this->assertSame('hi from openai', $reply);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer sk-table')
            && $request['model'] === 'gpt-4.1');
        $this->assertSame(12, $this->usage($openaiKey, $bigGroup)?->input_tokens);
        $this->assertNull($this->usage($openaiKey, $miniGroup));
        $this->assertSame(0, AiKeyGroupUsageDaily::query()->forProviderKey($geminiKey->id)->count());
    }

    public function test_using_without_a_model_takes_the_provider_model(): void
    {
        $group = $this->group('openai', 'gpt-4o-mini', 'openai_mini');
        $key = $this->key('openai', 'sk-table');
        $this->fakeOpenAi('ok', 5);

        app(AIService::class)->using('openai')->chat([new MessageDTO('user', 'Hi')]);

        Http::assertSent(fn (Request $request): bool => $request['model'] === 'gpt-4o-mini');
        $this->assertSame(5, $this->usage($key, $group)?->input_tokens);
    }

    public function test_profile_resolves_provider_and_model_from_config(): void
    {
        config(['ai.profiles.strong' => ['provider' => 'openai', 'model' => 'gpt-4.1']]);
        $group = $this->group('openai', 'gpt-4.1', 'openai_big');
        $key = $this->key('openai', 'sk-table');
        $this->fakeOpenAi('ok', 7);

        app(AIService::class)->profile('strong')->chat([new MessageDTO('user', 'Hi')]);

        Http::assertSent(fn (Request $request): bool => $request['model'] === 'gpt-4.1');
        $this->assertSame(7, $this->usage($key, $group)?->input_tokens);
    }

    public function test_unknown_profile_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(AIService::class)->profile('missing');
    }

    public function test_billing_off_uses_the_config_key_of_the_chosen_provider(): void
    {
        config(['ai.clients.openai.billing' => false]);
        $this->key('openai', 'sk-table');
        $this->fakeOpenAi('ok', 3);

        app(AIService::class)->using('openai')->chat([new MessageDTO('user', 'Hi')]);

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer sk-config'));
        $this->assertSame(0, AiKeyGroupUsageDaily::query()->count());
    }

    public function test_using_does_not_change_the_shared_service(): void
    {
        $service = app(AIService::class);
        $this->key('gemini', 'gemini-table');
        Http::fake([
            'api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => 'openai']]]]),
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'gemini']]]]],
            ]),
        ]);

        $service->using('openai')->chat([new MessageDTO('user', 'Hi')]);
        $reply = $service->chat([new MessageDTO('user', 'Hi')]);

        $this->assertSame('gemini', $reply);
    }

    public function test_chat_with_usage_reports_tokens_provider_and_model(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [['message' => ['content' => 'ok']]],
                'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 6],
            ]),
        ]);

        $result = app(AIService::class)->using('openai', 'gpt-4.1')->chatWithUsage([new MessageDTO('user', 'Hi')]);

        $this->assertSame('ok', $result->text);
        $this->assertSame(20, $result->inputTokens);
        $this->assertSame(6, $result->outputTokens);
        $this->assertSame('openai', $result->provider);
        $this->assertSame('gpt-4.1', $result->model);
    }

    public function test_gemini_input_tokens_now_count_against_the_group_limit(): void
    {
        config(['ai.clients.gemini.model' => 'gemini-3.5-flash']);
        $group = $this->group('gemini', 'gemini-3.5-flash', 'gemini_flash');
        $key = $this->key('gemini', 'gemini-table');
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'ok']]]]],
                'usageMetadata' => ['promptTokenCount' => 33, 'candidatesTokenCount' => 4],
            ]),
        ]);

        $result = app(AIService::class)->chatWithUsage([new MessageDTO('user', 'Hi')]);

        $this->assertSame('gemini', $result->provider);
        $this->assertSame(33, $this->usage($key, $group)?->input_tokens);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('x-goog-api-key', 'gemini-table'));
    }

    private function fakeOpenAi(string $text, int $inputTokens): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [['message' => ['content' => $text]]],
                'usage' => ['prompt_tokens' => $inputTokens],
            ]),
        ]);
    }

    private function group(string $provider, string $model, string $code): AiModelGroup
    {
        $group = AiModelGroup::query()->create([
            'provider' => $provider,
            'code' => $code,
            'daily_input_token_limit' => 10000,
            'is_reserve' => false,
            'reserve_input_tokens' => 0,
        ]);

        AiModel::query()->create(['provider' => $provider, 'model' => $model, 'group_id' => $group->id]);

        return $group;
    }

    private function key(string $provider, string $apiKey): AiProviderKey
    {
        return AiProviderKey::query()->create([
            'provider' => $provider,
            'label' => $provider.'-primary',
            'api_key' => $apiKey,
            'priority' => 0,
            'is_enabled' => true,
            'is_current' => true,
        ]);
    }

    private function usage(AiProviderKey $key, AiModelGroup $group): ?AiKeyGroupUsageDaily
    {
        return AiKeyGroupUsageDaily::query()
            ->forKeyGroupOnDate($key->id, $group->id, now()->utc()->toDateString())
            ->first();
    }
}
