<?php

namespace SecondBrain\AI\Events;

use Illuminate\Foundation\Events\Dispatchable;

final readonly class AiProvidersExhausted
{
    use Dispatchable;

    public function __construct(
        public string $profile,
        public array $attempts,
    ) {}
}
