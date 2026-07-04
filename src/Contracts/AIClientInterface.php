<?php

namespace SecondBrain\AI\Contracts;

use SecondBrain\Core\DTOs\MessageDTO;

interface AIClientInterface
{
    /**
     * @param  list<MessageDTO>  $messages
     */
    public function chat(array $messages, ?string $systemPrompt = null): string;
}
