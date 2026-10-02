<?php

namespace SecondBrain\AI\Builders;

use Illuminate\Database\Eloquent\Builder;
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
}
