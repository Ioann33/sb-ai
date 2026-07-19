<?php

namespace SecondBrain\AI\Contracts;

interface TranslationAIClientInterface
{
    public function chat(array $messages, ?string $systemPrompt = null, ?array $responseFormat = null): string;
}
