<?php

namespace SecondBrain\AI\Builders;

use Illuminate\Database\Eloquent\Builder;
use SecondBrain\AI\Models\AiKeyGroupUsageDaily;

/**
 * @extends Builder<AiKeyGroupUsageDaily>
 */
class AiKeyGroupUsageDailyBuilder extends Builder
{
    public function forProviderKey(int $apiKeyId): self
    {
        return $this->where('api_key_id', $apiKeyId);
    }
}
