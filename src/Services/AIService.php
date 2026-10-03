<?php

namespace SecondBrain\AI\Services;

use SecondBrain\AI\Contracts\AIClientInterface;
use SecondBrain\AI\DTOs\AiChatResult;

class AIService
{
    public function __construct(
        private readonly AIClientInterface $client,
        private readonly AiCurrentKeyUsage $usage,
    ) {}

    public function chat(array $messages, ?string $systemPrompt = null, ?array $responseFormat = null): string
    {
        return $this->usage->record(
            fn (): AiChatResult => $this->client->chat($messages, $systemPrompt, $responseFormat),
        )->text;
    }
}
