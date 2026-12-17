<?php

namespace SecondBrain\AI\DTOs;

readonly class AiChatResult
{
    public function __construct(
        public string $text,
        public ?int $inputTokens,
        public ?int $outputTokens = null,
        public ?string $provider = null,
        public ?string $model = null,
    ) {}

    public function withTarget(AiCallTarget $target): self
    {
        return new self($this->text, $this->inputTokens, $this->outputTokens, $target->provider, $target->model);
    }
}
