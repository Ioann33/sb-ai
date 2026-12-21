<?php

namespace SecondBrain\AI\Clients;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use SecondBrain\AI\Contracts\AIClientInterface;
use SecondBrain\AI\DTOs\AiChatResult;
use SecondBrain\AI\Support\TokenCount;
use SecondBrain\Core\DTOs\MessageDTO;

class GeminiClient implements AIClientInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl,
        private readonly bool $webSearch = false,
    ) {}

    public function chat(array $messages, ?string $systemPrompt = null, ?array $responseFormat = null): AiChatResult
    {
        $payload = [
            'contents' => $this->formatMessages($messages),
        ];

        if ($systemPrompt !== null) {
            $payload['systemInstruction'] = [
                'parts' => [
                    ['text' => $systemPrompt],
                ],
            ];
        }

        if ($this->webSearch) {
            $payload['tools'] = [
                ['google_search' => (object) []],
            ];
        }

        if ($responseFormat !== null) {
            $payload['generationConfig'] = [
                'responseMimeType' => 'application/json',
            ];
        }

        $data = $this->post("models/{$this->model}:generateContent", $payload, 60);

        return new AiChatResult(
            text: $this->text($data),
            inputTokens: TokenCount::from(data_get($data, 'usageMetadata.promptTokenCount')),
            outputTokens: $this->outputTokens($data),
        );
    }

    private function text(array $data): string
    {
        return collect(data_get($data, 'candidates.0.content.parts', []))
            ->reject(fn (array $part): bool => (bool) ($part['thought'] ?? false))
            ->pluck('text')
            ->implode('');
    }

    private function outputTokens(array $data): ?int
    {
        $answer = TokenCount::from(data_get($data, 'usageMetadata.candidatesTokenCount'));
        $thoughts = TokenCount::from(data_get($data, 'usageMetadata.thoughtsTokenCount'));

        if ($answer === null && $thoughts === null) {
            return null;
        }

        return ($answer ?? 0) + ($thoughts ?? 0);
    }

    private function formatMessages(array $messages): array
    {
        $formatted = [];

        foreach ($messages as $message) {
            $role = $message->role;
            if ($role === 'assistant') {
                $role = 'model';
            }

            $formatted[] = [
                'role' => $role,
                'parts' => $this->parts($message),
            ];
        }

        return $formatted;
    }

    private function parts(MessageDTO $message): array
    {
        if ($message->images === []) {
            return [['text' => $message->content]];
        }

        $parts = $message->content !== '' ? [['text' => $message->content]] : [];

        foreach ($message->images as $image) {
            $parts[] = ['inline_data' => ['mime_type' => $image->mimeType, 'data' => $image->base64]];
        }

        return $parts;
    }

    private function post(string $path, array $payload, int $timeout): array
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('No Gemini API key: add keys to ai.catalog and run ai:catalog, or set the provider\'s API key in .env.');
        }

        $response = Http::withHeaders([
            'x-goog-api-key' => $this->apiKey,
        ])
            ->timeout($timeout)
            ->post("{$this->baseUrl}/{$path}", $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Gemini request failed: '.$response->body());
        }

        return $response->json() ?? [];
    }
}
