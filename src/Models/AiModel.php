<?php

namespace SecondBrain\AI\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SecondBrain\AI\Builders\AiModelBuilder;

/** @method static AiModelBuilder query() */
class AiModel extends Model
{
    protected $fillable = [
        'provider',
        'model',
        'group_id',
    ];

    protected function casts(): array
    {
        return [
            'group_id' => 'integer',
        ];
    }

    public function newEloquentBuilder($query): AiModelBuilder
    {
        return new AiModelBuilder($query);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(AiModelGroup::class, 'group_id');
    }
}
