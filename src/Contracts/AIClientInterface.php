<?php

namespace SecondBrain\AI\Contracts;

interface AIClientInterface
{
    public function chat(array $messages, ?string $systemPrompt = null): string;
}
