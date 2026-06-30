<?php

namespace SecondBrain\AI\Providers;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use SecondBrain\AI\Contracts\AIProviderInterface;
use SecondBrain\Core\DTOs\MessageDTO;

class OpenAIProvider implements AIProviderInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl,
    ) {}

    public function chat(array $messages, ?string $systemPrompt = null): string
    {
        $response = Http::withToken($this->apiKey)
            ->timeout(60)
            ->post("{$this->baseUrl}/chat/completions", [
                'model' => $this->model,
                'messages' => $this->formatMessages($messages, $systemPrompt),
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('OpenAI request failed: '.$response->body());
        }

        return (string) data_get($response->json(), 'choices.0.message.content', '');
    }

    private function formatMessages(array $messages, ?string $systemPrompt): array
    {
        $formatted = [];

        if ($systemPrompt !== null) {
            $formatted[] = ['role' => 'system', 'content' => $systemPrompt];
        }

        foreach ($messages as $message) {
            $formatted[] = [
                'role' => $message->role,
                'content' => $message->content,
            ];
        }

        return $formatted;
    }
}
