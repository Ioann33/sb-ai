<?php

namespace SecondBrain\AI\Builders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use SecondBrain\AI\Models\AiModel;

/**
 * @extends Builder<AiModel>
 */
class AiModelBuilder extends Builder
{
    public function forProvider(string $provider): self
    {
        return $this->where('provider', $provider);
    }

    public function selectOptions(): array
    {
        return $this->orderBy('model')->pluck('model', 'model')->all();
    }

    /** @return Collection<int, AiModel> */
    public function withGroupOrdered(): Collection
    {
        return $this->with('group')->orderBy('model')->get();
    }
}
