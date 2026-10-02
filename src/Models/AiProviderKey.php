<?php

namespace SecondBrain\AI\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use SecondBrain\AI\Builders\AiProviderKeyBuilder;

/** @method static AiProviderKeyBuilder query() */
class AiProviderKey extends Model
{
    protected $hidden = [
        'api_key',
    ];

    protected $fillable = [
        'provider',
        'label',
        'api_key',
        'priority',
        'is_enabled',
        'is_current',
        'last_alerted_on',
    ];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'priority' => 'integer',
            'is_enabled' => 'boolean',
            'is_current' => 'boolean',
            'last_alerted_on' => 'date',
        ];
    }

    public function newEloquentBuilder($query): AiProviderKeyBuilder
    {
        return new AiProviderKeyBuilder($query);
    }

    /**
     * @return HasMany<int, AiKeyGroupUsageDaily>
     */
    public function usages(): HasMany
    {
        return $this->hasMany(AiKeyGroupUsageDaily::class, 'api_key_id');
    }
}
