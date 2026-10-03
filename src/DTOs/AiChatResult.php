<?php

namespace SecondBrain\AI\DTOs;

readonly class AiChatResult
{
    public function __construct(
        public string $text,
        public ?int $inputTokens,
    ) {}
}
