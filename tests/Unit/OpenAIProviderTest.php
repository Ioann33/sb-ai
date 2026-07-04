<?php

namespace SecondBrain\AI\Tests\Unit;

use Illuminate\Support\Facades\Http;
use SecondBrain\AI\Providers\OpenAIProvider;
use SecondBrain\Core\DTOs\MessageDTO;
use Tests\TestCase;

class OpenAIProviderTest extends TestCase
{
    public function test_chat_uses_completions_endpoint_when_web_search_disabled(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Hello from completions']],
                ],
            ]),
        ]);

        $provider = new OpenAIProvider(
            apiKey: 'test-key',
            model: 'gpt-4o-mini',
            baseUrl: 'https://api.openai.com/v1',
            webSearch: false,
        );

        $reply = $provider->chat([new MessageDTO('user', 'Hi')], 'You are helpful.');

        $this->assertSame('Hello from completions', $reply);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.openai.com/v1/chat/completions'
                && ! isset($request->data()['tools']);
        });
    }

    public function test_chat_uses_responses_endpoint_with_web_search_tool_when_enabled(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'output_text' => 'Hello from web search',
            ]),
        ]);

        $provider = new OpenAIProvider(
            apiKey: 'test-key',
            model: 'gpt-5.5',
            baseUrl: 'https://api.openai.com/v1',
            webSearch: true,
        );

        $reply = $provider->chat([new MessageDTO('user', 'Latest AI news?')], 'You are helpful.');

        $this->assertSame('Hello from web search', $reply);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.openai.com/v1/responses'
                && $request->data()['tools'] === [['type' => 'web_search']]
                && $request->data()['instructions'] === 'You are helpful.'
                && $request->data()['input'] === [
                    ['role' => 'user', 'content' => 'Latest AI news?'],
                ];
        });
    }

    public function test_web_search_extracts_text_from_output_array_when_output_text_missing(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'output' => [
                    [
                        'type' => 'message',
                        'content' => [
                            ['type' => 'output_text', 'text' => 'Parsed from output array'],
                        ],
                    ],
                ],
            ]),
        ]);

        $provider = new OpenAIProvider(
            apiKey: 'test-key',
            model: 'gpt-5.5',
            baseUrl: 'https://api.openai.com/v1',
            webSearch: true,
        );

        $reply = $provider->chat([new MessageDTO('user', 'Hi')]);

        $this->assertSame('Parsed from output array', $reply);
    }
}
