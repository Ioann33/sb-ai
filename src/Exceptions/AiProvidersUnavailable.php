<?php

namespace SecondBrain\AI\Exceptions;

use RuntimeException;

final class AiProvidersUnavailable extends RuntimeException
{
    public function __construct(public readonly string $profile, public readonly array $attempts)
    {
        parent::__construct("No AI provider can answer for profile {$profile}.");
    }

    public function onlyLimits(): bool
    {
        return $this->attempts !== [] && array_unique(array_values($this->attempts)) === ['limit'];
    }
}
