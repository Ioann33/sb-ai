<?php

namespace SecondBrain\AI\Events;

use Illuminate\Foundation\Events\Dispatchable;

final readonly class AiProviderPaused
{
    use Dispatchable;

    public function __construct(
        public string $provider,
        public int $minutes,
        public string $detail,
    ) {}
}
