<?php

namespace SecondBrain\AI\Builders;

use Illuminate\Database\Eloquent\Builder;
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
}
