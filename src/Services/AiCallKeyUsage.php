<?php

namespace SecondBrain\AI\Services;

use Illuminate\Support\Collection;
use SecondBrain\AI\Models\AiKeyGroupUsageDaily;
use SecondBrain\AI\Models\AiModelGroup;
use SecondBrain\AI\Models\AiProviderKey;

final class AiCallKeyUsage
{
    public function inputTokensByGroup(Collection $groups): Collection
    {
        if ($groups->isEmpty()) {
            return collect();
        }

        $usage = AiKeyGroupUsageDaily::query()
            ->onDate(now()->utc()->toDateString())
            ->get()
            ->groupBy(fn (AiKeyGroupUsageDaily $row): int => $row->group_id);

        $keysByProvider = [];

        return $groups->mapWithKeys(function (AiModelGroup $group) use ($usage, &$keysByProvider): array {
            $keysByProvider[$group->provider] ??= AiProviderKey::query()->orderedForCall($group->provider);
            $rows = $usage->get($group->id, collect())->keyBy(
                fn (AiKeyGroupUsageDaily $row): int => $row->api_key_id,
            );

            return [$group->id => $this->tokens($keysByProvider[$group->provider], $group, $rows)];
        });
    }

    private function tokens(Collection $keys, AiModelGroup $group, Collection $rows): int
    {
        if ($keys->isEmpty()) {
            return 0;
        }

        $chosen = $keys->first(function (AiProviderKey $key, int $index) use ($keys, $group, $rows): bool {
            return $index === $keys->count() - 1 || ! $this->blocked($group, $rows->get($key->id));
        });

        $row = $chosen instanceof AiProviderKey ? $rows->get($chosen->id) : null;

        return $row instanceof AiKeyGroupUsageDaily ? (int) $row->input_tokens : 0;
    }

    private function blocked(AiModelGroup $group, mixed $usage): bool
    {
        $input = $usage instanceof AiKeyGroupUsageDaily ? (int) $usage->input_tokens : 0;
        $reserved = $usage instanceof AiKeyGroupUsageDaily ? (int) $usage->reserved_tokens : 0;

        if ($group->is_reserve && $group->reserve_input_tokens > 0) {
            return $input + $reserved + $group->reserve_input_tokens > $group->daily_input_token_limit;
        }

        return $input + $reserved >= $group->daily_input_token_limit;
    }
}
