<?php

namespace SecondBrain\AI\Services;

use SecondBrain\AI\Contracts\AIClientInterface;

class AIService
{
    public function __construct(
        private readonly AIClientInterface $client,
    ) {}

    public function chat(array $messages, ?string $systemPrompt = null, ?array $responseFormat = null): string
    {
        return $this->client->chat($messages, $systemPrompt, $responseFormat)->text;
    }
}
