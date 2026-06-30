<?php

namespace SecondBrain\AI\Services;

use SecondBrain\AI\Contracts\AIProviderInterface;

class AIService
{
    public function __construct(
        private readonly AIProviderInterface $provider,
    ) {}

    public function chat(array $messages, ?string $systemPrompt = null): string
    {
        return $this->provider->chat($messages, $systemPrompt);
    }
}
