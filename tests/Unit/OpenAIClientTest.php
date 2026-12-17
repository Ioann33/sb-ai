<?php

namespace SecondBrain\AI\Tests\Unit;

use Illuminate\Support\Facades\Http;
use SecondBrain\AI\Clients\OpenAIClient;
use SecondBrain\Core\DTOs\ImageDTO;
use SecondBrain\Core\DTOs\MessageDTO;
use SecondBrain\AI\Tests\TestCase;

class OpenAIClientTest extends TestCase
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

        $client = new OpenAIClient(
            apiKey: 'test-key',
            model: 'gpt-4o-mini',
            baseUrl: 'https://api.openai.com/v1',
            webSearch: false,
        );

        $result = $client->chat([new MessageDTO('user', 'Hi')], 'You are helpful.');

        $this->assertSame('Hello from completions', $result->text);
        $this->assertNull($result->inputTokens);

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

        $client = new OpenAIClient(
            apiKey: 'test-key',
            model: 'gpt-5.5',
            baseUrl: 'https://api.openai.com/v1',
            webSearch: true,
        );

        $result = $client->chat([new MessageDTO('user', 'Latest AI news?')], 'You are helpful.');

        $this->assertSame('Hello from web search', $result->text);
        $this->assertNull($result->inputTokens);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.openai.com/v1/responses'
                && $request->data()['tools'] === [['type' => 'web_search']]
                && $request->data()['instructions'] === 'You are helpful.'
                && $request->data()['input'] === [
                    ['role' => 'user', 'content' => 'Latest AI news?'],
                ];
        });
    }

    public function test_chat_sends_response_format_when_provided(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => '{"confidence":80}']],
                ],
            ]),
        ]);

        $client = new OpenAIClient(
            apiKey: 'test-key',
            model: 'gpt-4o-mini',
            baseUrl: 'https://api.openai.com/v1',
            webSearch: false,
        );

        $result = $client->chat(
            [new MessageDTO('user', 'Analyze')],
            'Return JSON.',
            ['type' => 'json_object'],
        );

        $this->assertSame('{"confidence":80}', $result->text);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.openai.com/v1/chat/completions'
                && $request->data()['response_format'] === ['type' => 'json_object'];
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

        $client = new OpenAIClient(
            apiKey: 'test-key',
            model: 'gpt-5.5',
            baseUrl: 'https://api.openai.com/v1',
            webSearch: true,
        );

        $result = $client->chat([new MessageDTO('user', 'Hi')]);

        $this->assertSame('Parsed from output array', $result->text);
    }

    public function test_completions_response_exposes_prompt_tokens(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Hello']],
                ],
                'usage' => [
                    'prompt_tokens' => 42,
                    'completion_tokens' => 7,
                    'total_tokens' => 49,
                ],
            ]),
        ]);

        $result = $this->client(webSearch: false)->chat([new MessageDTO('user', 'Hi')]);

        $this->assertSame('Hello', $result->text);
        $this->assertSame(42, $result->inputTokens);
        $this->assertSame(7, $result->outputTokens);
    }

    public function test_responses_api_exposes_input_tokens(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'output_text' => 'Hello',
                'usage' => [
                    'input_tokens' => 18,
                    'output_tokens' => 4,
                ],
            ]),
        ]);

        $result = $this->client(webSearch: true)->chat([new MessageDTO('user', 'Hi')]);

        $this->assertSame('Hello', $result->text);
        $this->assertSame(18, $result->inputTokens);
        $this->assertSame(4, $result->outputTokens);
    }

    public function test_input_tokens_stay_empty_when_reading_is_disabled(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Hello']],
                ],
                'usage' => [
                    'prompt_tokens' => 42,
                ],
            ]),
        ]);

        $client = new OpenAIClient(
            apiKey: 'test-key',
            model: 'gpt-4o-mini',
            baseUrl: 'https://api.openai.com/v1',
            webSearch: false,
            readInputTokens: false,
        );

        $result = $client->chat([new MessageDTO('user', 'Hi')]);

        $this->assertSame('Hello', $result->text);
        $this->assertNull($result->inputTokens);
    }

    public function test_completions_send_text_and_images_as_content_parts(): void
    {
        Http::fake(['api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => 'a cat']]]])]);

        $this->client(webSearch: false)->chat([$this->photoMessage()]);

        Http::assertSent(fn ($request): bool => $request['messages'][0]['content'] === [
            ['type' => 'text', 'text' => 'What is on the photo?'],
            ['type' => 'image_url', 'image_url' => ['url' => 'data:image/jpeg;base64,'.base64_encode('jpeg-bytes')]],
        ]);
    }

    public function test_responses_api_sends_images_as_input_image(): void
    {
        Http::fake(['api.openai.com/*' => Http::response(['output_text' => 'a cat'])]);

        $this->client(webSearch: true)->chat([$this->photoMessage()]);

        Http::assertSent(fn ($request): bool => $request['input'][0]['content'] === [
            ['type' => 'input_text', 'text' => 'What is on the photo?'],
            ['type' => 'input_image', 'image_url' => 'data:image/jpeg;base64,'.base64_encode('jpeg-bytes')],
        ]);
    }

    public function test_text_only_message_keeps_plain_string_content(): void
    {
        Http::fake(['api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => 'ok']]]])]);

        $this->client(webSearch: false)->chat([new MessageDTO('user', 'Hi')]);

        Http::assertSent(fn ($request): bool => $request['messages'][0]['content'] === 'Hi');
    }

    private function photoMessage(): MessageDTO
    {
        return new MessageDTO(
            role: 'user',
            content: 'What is on the photo?',
            images: [ImageDTO::fromBinary('jpeg-bytes', 'image/jpeg')],
        );
    }

    private function client(bool $webSearch): OpenAIClient
    {
        return new OpenAIClient(
            apiKey: 'test-key',
            model: 'gpt-4o-mini',
            baseUrl: 'https://api.openai.com/v1',
            webSearch: $webSearch,
        );
    }
}
