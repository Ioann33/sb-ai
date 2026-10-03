<?php

namespace SecondBrain\AI\Events;

use Illuminate\Foundation\Events\Dispatchable;
use SecondBrain\AI\Enums\AiProviderKeyAlertReason;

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
        $this->detail = $detail === null ? null : self::sanitizeDetail($detail);
    }

    private static function sanitizeDetail(string $detail): string
    {
        $detail = trim(preg_replace('/\s+/u', ' ', $detail) ?? '');

        if ($detail === '') {
            return 'No error detail available.';
        }

        return mb_strlen($detail) > 500
            ? mb_substr($detail, 0, 497).'...'
            : $detail;
    }
}
