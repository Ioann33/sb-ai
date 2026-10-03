<?php

namespace SecondBrain\AI\Services;

use SecondBrain\AI\Contracts\AIClientInterface;
use SecondBrain\AI\DTOs\AiChatResult;
use SecondBrain\AI\Models\AiProviderKey;

class AIService
{
    public function __construct(
        private readonly AIClientInterface $client,
        private readonly AiClientFactory $clients,
        private readonly AiCurrentKeyUsage $usage,
    ) {}

    public function chat(array $messages, ?string $systemPrompt = null, ?array $responseFormat = null): string
    {
        return $this->usage->record(
            fn (): AiChatResult => $this->client->chat($messages, $systemPrompt, $responseFormat),
            fn (AiProviderKey $key): AiChatResult => $this->clientFor($key)->chat($messages, $systemPrompt, $responseFormat),
        )->text;
    }

    private function clientFor(AiProviderKey $key): AIClientInterface
    {
        $provider = (string) config('ai.active_client', 'openai');
        $config = array_merge(
            (array) config("ai.clients.{$provider}", []),
            (array) config('ai.client', []),
        );
        $config['api_key'] = $key->api_key;

        return $this->clients->make($provider, $config);
    }
}
