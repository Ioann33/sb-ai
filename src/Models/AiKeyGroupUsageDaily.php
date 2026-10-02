<?php

namespace SecondBrain\AI\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SecondBrain\AI\Builders\AiKeyGroupUsageDailyBuilder;

/** @method static AiKeyGroupUsageDailyBuilder query() */
class AiKeyGroupUsageDaily extends Model
{
    protected $table = 'ai_key_group_usage_daily';

    protected $fillable = [
        'api_key_id',
        'group_id',
        'usage_date',
        'input_tokens',
        'reserved_tokens',
        'request_count',
    ];

    protected function casts(): array
    {
        return [
            'api_key_id' => 'integer',
            'group_id' => 'integer',
            'usage_date' => 'date',
            'input_tokens' => 'integer',
            'reserved_tokens' => 'integer',
            'request_count' => 'integer',
        ];
    }

    public function newEloquentBuilder($query): AiKeyGroupUsageDailyBuilder
    {
        return new AiKeyGroupUsageDailyBuilder($query);
    }

    public function providerKey(): BelongsTo
    {
        return $this->belongsTo(AiProviderKey::class, 'api_key_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(AiModelGroup::class, 'group_id');
    }
}
