<?php

namespace SecondBrain\AI\Tests\Feature;

use Illuminate\Support\Facades\Http;
use SecondBrain\AI\Contracts\AIClientInterface;
use SecondBrain\AI\Services\AIService;
use SecondBrain\AI\Tests\TestCase;

class AITestCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('ai.active_client', 'openai');
        config()->set('ai.client', [
            'api_key' => '',
            'model' => 'gpt-4o-mini',
            'base_url' => 'https://api.openai.com/v1',
            'web_search' => false,
        ]);
        $this->app->forgetInstance(AIClientInterface::class);
        $this->app->forgetInstance(AIService::class);
    }

    public function test_ping_option_checks_wiring_without_api_call(): void
    {
        Http::fake();

        $this->artisan('ai:test', ['--ping' => true])
            ->expectsOutputToContain('AIService is registered and ready.')
            ->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_command_fails_when_api_key_missing(): void
    {
        config()->set('ai.client.api_key', '');

        Http::fake();

        $this->mock(AIService::class)
            ->shouldNotReceive('chat');

        $this->artisan('ai:test')
            ->expectsOutputToContain('Active AI client API key is not configured')
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_command_calls_openai_and_prints_reply(): void
    {
        config()->set('ai.client.api_key', 'test-key');

        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'OK']],
                ],
            ]),
        ]);

        $this->artisan('ai:test', ['message' => 'Hello'])
            ->expectsOutputToContain('Reply:')
            ->expectsOutputToContain('OK')
            ->assertSuccessful();

        Http::assertSentCount(1);
    }
}
