<?php

namespace SecondBrain\AI\Events;

use Illuminate\Foundation\Events\Dispatchable;
use SecondBrain\AI\Enums\AiProviderKeyAlertReason;
use SecondBrain\AI\Support\AiErrorDetail;

final readonly class AiProviderKeyAlert
{
    use Dispatchable;

    public ?string $detail;

    public function __construct(
        public int $keyId,
        public AiProviderKeyAlertReason $reason,
        public ?string $groupCode = null,
        ?string $detail = null,
    ) {
        $this->detail = $detail === null ? null : AiErrorDetail::clean($detail);
    }
}
