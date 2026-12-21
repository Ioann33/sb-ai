<?php

namespace SecondBrain\AI\Tests\Unit;

use Illuminate\Support\Facades\Http;
use SecondBrain\AI\Clients\GeminiClient;
use SecondBrain\AI\DTOs\AiChatResult;
use SecondBrain\Core\DTOs\ImageDTO;
use SecondBrain\Core\DTOs\MessageDTO;
use SecondBrain\AI\Tests\TestCase;

class GeminiClientTest extends TestCase
{
    public function test_chat_generates_content_correctly(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Hello from Gemini'],
                            ],
                            'role' => 'model',
                        ],
                        'finishReason' => 'STOP',
                        'index' => 0,
                    ],
                ],
            ]),
        ]);

        $client = new GeminiClient(
            apiKey: 'test-key',
            model: 'gemini-1.5-flash',
            baseUrl: 'https://generativelanguage.googleapis.com/v1beta',
            webSearch: false,
        );

        $result = $client->chat([new MessageDTO('user', 'Hi')], 'You are a helpful assistant.');

        $this->assertSame('Hello from Gemini', $result->text);
        $this->assertNull($result->inputTokens);

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent'
                && $request->header('x-goog-api-key')[0] === 'test-key'
                && $data['contents'] === [
                    [
                        'role' => 'user',
                        'parts' => [['text' => 'Hi']],
                    ],
                ]
                && $data['systemInstruction'] === [
                    'parts' => [['text' => 'You are a helpful assistant.']],
                ]
                && ! isset($data['tools']);
        });
    }

    public function test_chat_uses_google_search_when_enabled(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Grounded hello'],
                            ],
                            'role' => 'model',
                        ],
                    ],
                ],
            ]),
        ]);

        $client = new GeminiClient(
            apiKey: 'test-key',
            model: 'gemini-1.5-flash',
            baseUrl: 'https://generativelanguage.googleapis.com/v1beta',
            webSearch: true,
        );

        $result = $client->chat([new MessageDTO('user', 'Current weather?')]);

        $this->assertSame('Grounded hello', $result->text);

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent'
                && isset($data['tools'][0]['google_search'])
                && $data['tools'][0]['google_search'] instanceof \stdClass;
        });
    }

    public function test_chat_sets_response_mime_type_when_format_provided(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => '{"response": "ok"}'],
                            ],
                            'role' => 'model',
                        ],
                    ],
                ],
            ]),
        ]);

        $client = new GeminiClient(
            apiKey: 'test-key',
            model: 'gemini-1.5-flash',
            baseUrl: 'https://generativelanguage.googleapis.com/v1beta',
            webSearch: false,
        );

        $result = $client->chat(
            [new MessageDTO('user', 'Generate JSON')],
            null,
            ['type' => 'json_object']
        );

        $this->assertSame('{"response": "ok"}', $result->text);

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent'
                && $data['generationConfig']['responseMimeType'] === 'application/json';
        });
    }

    public function test_usage_metadata_gives_input_and_output_tokens(): void
    {
        $result = $this->chatWithUsage(['promptTokenCount' => 99, 'candidatesTokenCount' => 12]);

        $this->assertSame('Hello from Gemini', $result->text);
        $this->assertSame(99, $result->inputTokens);
        $this->assertSame(12, $result->outputTokens);
    }

    public function test_thinking_tokens_count_as_output(): void
    {
        $result = $this->chatWithUsage([
            'promptTokenCount' => 99,
            'candidatesTokenCount' => 12,
            'thoughtsTokenCount' => 30,
        ]);

        $this->assertSame(42, $result->outputTokens);
    }

    public function test_tokens_are_empty_without_usage_metadata(): void
    {
        $result = $this->chatWithUsage(null);

        $this->assertNull($result->inputTokens);
        $this->assertNull($result->outputTokens);
    }

    public function test_answer_split_into_parts_is_joined_without_thoughts(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [
                ['text' => 'Planning the answer', 'thought' => true],
                ['text' => 'Glory to God after so '],
                ['text' => 'many months.'],
            ]]]],
        ])]);

        $client = new GeminiClient(
            apiKey: 'test-key',
            model: 'gemini-1.5-flash',
            baseUrl: 'https://generativelanguage.googleapis.com/v1beta',
        );

        $result = $client->chat([new MessageDTO('user', 'I got the job!')]);

        $this->assertSame('Glory to God after so many months.', $result->text);
    }

    public function test_images_are_sent_as_inline_data(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'a cat']]]]],
        ])]);

        $client = new GeminiClient(
            apiKey: 'test-key',
            model: 'gemini-1.5-flash',
            baseUrl: 'https://generativelanguage.googleapis.com/v1beta',
        );

        $client->chat([new MessageDTO(
            role: 'user',
            content: 'What is on the photo?',
            images: [ImageDTO::fromBinary('png-bytes', 'image/png')],
        )]);

        Http::assertSent(fn ($request): bool => $request['contents'][0]['parts'] === [
            ['text' => 'What is on the photo?'],
            ['inline_data' => ['mime_type' => 'image/png', 'data' => base64_encode('png-bytes')]],
        ]);
    }

    private function chatWithUsage(?array $usageMetadata): AiChatResult
    {
        $response = [
            'candidates' => [
                ['content' => ['parts' => [['text' => 'Hello from Gemini']]]],
            ],
        ];

        if ($usageMetadata !== null) {
            $response['usageMetadata'] = $usageMetadata;
        }

        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($response)]);

        $client = new GeminiClient(
            apiKey: 'test-key',
            model: 'gemini-1.5-flash',
            baseUrl: 'https://generativelanguage.googleapis.com/v1beta',
        );

        return $client->chat([new MessageDTO('user', 'Hi')]);
    }
}
