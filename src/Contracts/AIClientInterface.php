<?php

namespace SecondBrain\AI\Contracts;

use SecondBrain\AI\DTOs\AiChatResult;
use SecondBrain\Core\DTOs\MessageDTO;

interface AIClientInterface
{
    /**
     * @param  list<MessageDTO>  $messages
     * @param  array<string, mixed>|null  $responseFormat
     */
    public function chat(array $messages, ?string $systemPrompt = null, ?array $responseFormat = null): AiChatResult;
}
