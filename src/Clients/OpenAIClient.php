<?php

namespace SecondBrain\AI\Clients;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use SecondBrain\AI\Contracts\AIClientInterface;
use SecondBrain\AI\Contracts\TranslationAIClientInterface;

class OpenAIClient implements AIClientInterface, TranslationAIClientInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl,
        private readonly bool $webSearch = false,
    ) {}

    public function chat(array $messages, ?string $systemPrompt = null, ?array $responseFormat = null): string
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

        return (string) data_get($data, 'choices.0.message.content', '');
    }

    private function chatWithWebSearch(array $messages, ?string $systemPrompt): string
    {
        $payload = [
            'model' => $this->model,
            'input' => $this->formatMessageItems($messages),
            'tools' => [
                ['type' => 'web_search'],
            ],
        ];

        if ($systemPrompt !== null) {
            $payload['instructions'] = $systemPrompt;
        }

        return $this->extractResponseText($this->post('responses', $payload, 120));
    }

    private function formatMessages(array $messages, ?string $systemPrompt): array
    {
        $formatted = $this->formatMessageItems($messages);

        if ($systemPrompt !== null) {
            array_unshift($formatted, ['role' => 'system', 'content' => $systemPrompt]);
        }

        return $formatted;
    }

    private function formatMessageItems(array $messages): array
    {
        $formatted = [];

        foreach ($messages as $message) {
            $formatted[] = [
                'role' => $message->role,
                'content' => $message->content,
            ];
        }

        return $formatted;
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
}
