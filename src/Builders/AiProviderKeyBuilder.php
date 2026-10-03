<?php

namespace SecondBrain\AI\Builders;

use Illuminate\Database\Eloquent\Builder;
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
}
