<?php

namespace SecondBrain\AI\Builders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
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

    public function forKeyGroupOnDate(int $apiKeyId, int $groupId, string $usageDate): self
    {
        return $this->forProviderKey($apiKeyId)
            ->where('group_id', $groupId)
            ->where('usage_date', $usageDate);
    }

    public function onDate(string $usageDate): self
    {
        return $this->where('usage_date', $usageDate);
    }

    /** @return Collection<int, int> */
    public function inputTokensByGroupOnDate(string $usageDate): Collection
    {
        return $this->onDate($usageDate)
            ->get()
            ->groupBy(fn (AiKeyGroupUsageDaily $row): int => $row->group_id)
            ->map(fn (Collection $items): int => (int) $items->sum('input_tokens'));
    }
}
