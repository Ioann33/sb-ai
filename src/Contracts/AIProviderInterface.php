<?php

namespace SecondBrain\AI\Contracts;

interface AIProviderInterface
{
    public function chat(array $messages, ?string $systemPrompt = null): string;
}
