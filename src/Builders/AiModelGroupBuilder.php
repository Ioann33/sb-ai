<?php

namespace SecondBrain\AI\Builders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use SecondBrain\AI\Models\AiModelGroup;

/**
 * @extends Builder<AiModelGroup>
 */
class AiModelGroupBuilder extends Builder
{
    public function forProvider(string $provider): self
    {
        return $this->where('provider', $provider);
    }

    /** @return Collection<int, AiModelGroup> */
    public function orderedByCode(): Collection
    {
        return $this->orderBy('code')->get();
    }
}
