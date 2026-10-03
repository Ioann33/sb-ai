<?php

namespace SecondBrain\AI\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use SecondBrain\AI\Builders\AiModelGroupBuilder;

/** @method static AiModelGroupBuilder query() */
class AiModelGroup extends Model
{
    protected $fillable = [
        'provider',
        'code',
        'daily_input_token_limit',
        'is_reserve',
        'reserve_input_tokens',
    ];

    protected function casts(): array
    {
        return [
            'daily_input_token_limit' => 'integer',
            'is_reserve' => 'boolean',
            'reserve_input_tokens' => 'integer',
        ];
    }

    public function newEloquentBuilder($query): AiModelGroupBuilder
    {
        return new AiModelGroupBuilder($query);
    }

    /**
     * @return HasMany<int, AiModel>
     */
    public function models(): HasMany
    {
        return $this->hasMany(AiModel::class, 'group_id');
    }

    /**
     * @return HasMany<int, AiKeyGroupUsageDaily>
     */
    public function usages(): HasMany
    {
        return $this->hasMany(AiKeyGroupUsageDaily::class, 'group_id');
    }
}
