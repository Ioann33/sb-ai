<?php

namespace SecondBrain\AI\Builders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use SecondBrain\AI\Models\AiProviderKey;

/**
 * @extends Builder<AiProviderKey>
 */
class AiProviderKeyBuilder extends Builder
{
    public function forProvider(string $provider): self
    {
        return $this->where('provider', $provider);
    }

    public function ordered(): self
    {
        return $this->orderBy('priority')->orderBy('id');
    }

    public function whereCurrent(): self
    {
        return $this->where('is_current', true);
    }

    public function exceptLabels(array $labels): self
    {
        return $this->whereNotIn('label', $labels);
    }

    public function enabled(): self
    {
        return $this->where('is_enabled', true);
    }

    /** @return Collection<int, AiProviderKey> */
    public function orderedForCall(string $provider): Collection
    {
        return $this->forProvider($provider)
            ->enabled()
            ->orderByDesc('is_current')
            ->ordered()
            ->get()
            ->values();
    }
}
