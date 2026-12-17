<?php

namespace SecondBrain\AI\Clients;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use SecondBrain\AI\Contracts\AIClientInterface;
use SecondBrain\AI\DTOs\AiChatResult;
use SecondBrain\AI\Support\TokenCount;
use SecondBrain\Core\DTOs\MessageDTO;

class OpenAIClient implements AIClientInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl,
        private readonly bool $webSearch = false,
        private readonly bool $readInputTokens = true,
    ) {}

    public function chat(array $messages, ?string $systemPrompt = null, ?array $responseFormat = null): AiChatResult
    {
        if ($this->webSearch) {
            return $this->chatWithWebSearch($messages, $systemPrompt);
        }

        $payload = [
            'model' => $this->model,
            'messages' => $this->formatMessages($messages, $systemPrompt),
        ];

        if ($responseFormat !== null) {
            $payload['response_format'] = $responseFormat;
        }

        $data = $this->post('chat/completions', $payload, 60);

        return new AiChatResult(
            text: (string) data_get($data, 'choices.0.message.content', ''),
            inputTokens: $this->inputTokens($data, 'usage.prompt_tokens'),
            outputTokens: TokenCount::from(data_get($data, 'usage.completion_tokens')),
        );
    }

    private function chatWithWebSearch(array $messages, ?string $systemPrompt): AiChatResult
    {
        $payload = [
            'model' => $this->model,
            'input' => $this->formatMessageItems($messages, responsesApi: true),
            'tools' => [
                ['type' => 'web_search'],
            ],
        ];

        if ($systemPrompt !== null) {
            $payload['instructions'] = $systemPrompt;
        }

        $data = $this->post('responses', $payload, 120);

        return new AiChatResult(
            text: $this->extractResponseText($data),
            inputTokens: $this->inputTokens($data, 'usage.input_tokens'),
            outputTokens: TokenCount::from(data_get($data, 'usage.output_tokens')),
        );
    }

    private function formatMessages(array $messages, ?string $systemPrompt): array
    {
        $formatted = $this->formatMessageItems($messages);

        if ($systemPrompt !== null) {
            array_unshift($formatted, ['role' => 'system', 'content' => $systemPrompt]);
        }

        return $formatted;
    }

    private function formatMessageItems(array $messages, bool $responsesApi = false): array
    {
        $formatted = [];

        foreach ($messages as $message) {
            $formatted[] = [
                'role' => $message->role,
                'content' => $message->images === []
                    ? $message->content
                    : $this->contentParts($message, $responsesApi),
            ];
        }

        return $formatted;
    }

    private function contentParts(MessageDTO $message, bool $responsesApi): array
    {
        $parts = [];

        if ($message->content !== '') {
            $parts[] = ['type' => $responsesApi ? 'input_text' : 'text', 'text' => $message->content];
        }

        foreach ($message->images as $image) {
            $parts[] = $responsesApi
                ? ['type' => 'input_image', 'image_url' => $image->dataUrl()]
                : ['type' => 'image_url', 'image_url' => ['url' => $image->dataUrl()]];
        }

        return $parts;
    }

    private function post(string $path, array $payload, int $timeout): array
    {
        $response = Http::withToken($this->apiKey)
            ->timeout($timeout)
            ->post("{$this->baseUrl}/{$path}", $payload);

        if (! $response->successful()) {
            throw new RuntimeException('OpenAI request failed: '.$response->body());
        }

        return $response->json() ?? [];
    }

    private function extractResponseText(?array $data): string
    {
        $outputText = data_get($data, 'output_text');
        if (! empty($outputText)) {
            return (string) $outputText;
        }

        foreach (data_get($data, 'output', []) as $item) {
            if (data_get($item, 'type') !== 'message') {
                continue;
            }

            foreach (data_get($item, 'content', []) as $content) {
                if (data_get($content, 'type') === 'output_text') {
                    return (string) data_get($content, 'text', '');
                }
            }
        }

        return '';
    }

    private function inputTokens(array $data, string $path): ?int
    {
        if (! $this->readInputTokens) {
            return null;
        }

        return TokenCount::from(data_get($data, $path));
    }
}
