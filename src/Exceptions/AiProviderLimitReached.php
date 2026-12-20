<?php

namespace SecondBrain\AI\Exceptions;

use RuntimeException;

final class AiProviderLimitReached extends RuntimeException
{
    public function __construct(public readonly string $provider)
    {
        parent::__construct("Every {$provider} key is at its daily limit.");
    }
}
