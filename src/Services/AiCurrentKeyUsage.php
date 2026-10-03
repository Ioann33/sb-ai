<?php

namespace SecondBrain\AI\Services;

use Illuminate\Support\Facades\DB;
use SecondBrain\AI\Builders\AiKeyGroupUsageDailyBuilder;
use SecondBrain\AI\DTOs\AiChatResult;
use SecondBrain\AI\DTOs\AiDailyUsageTarget;
use SecondBrain\AI\Models\AiKeyGroupUsageDaily;
use SecondBrain\AI\Models\AiModel;
use SecondBrain\AI\Models\AiProviderKey;
use Throwable;

final class AiCurrentKeyUsage
{
    public function record(callable $call): AiChatResult
    {
        $target = $this->target();

        if ($target === null) {
            return $call();
        }

        $held = $this->hold($target);

        try {
            $result = $call();
        } catch (Throwable $exception) {
            $this->release($target, $held);

            throw $exception;
        }

        $this->commit($target, $held, $result->inputTokens);

        return $result;
    }

    private function target(): ?AiDailyUsageTarget
    {
        $provider = (string) config('ai.active_client', '');

        if ($provider === '' || ! filter_var(config("ai.clients.{$provider}.billing"), FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        $modelName = (string) config('ai.client.model', '');

        if ($modelName === '') {
            return null;
        }

        $model = AiModel::query()->forProvider($provider)->where('model', $modelName)->first();

        if ($model === null || $model->group_id === null) {
            return null;
        }

        $group = $model->group;
        $key = AiProviderKey::query()->forProvider($provider)->whereCurrent()->first();

        if ($group === null || $key === null) {
            return null;
        }

        return new AiDailyUsageTarget(
            apiKeyId: $key->id,
            groupId: $group->id,
            usageDate: now()->utc()->toDateString(),
            dailyInputTokenLimit: $group->daily_input_token_limit,
            isReserve: $group->is_reserve,
            reserveInputTokens: $group->reserve_input_tokens,
        );
    }

    private function hold(AiDailyUsageTarget $target): int
    {
        if (! $target->isReserve || $target->reserveInputTokens <= 0) {
            return 0;
        }

        $this->ensureRow($target);

        $updated = $this->usage($target)
            ->whereRaw(
                'input_tokens + reserved_tokens + ? <= ?',
                [$target->reserveInputTokens, $target->dailyInputTokenLimit],
            )
            ->update([
                'reserved_tokens' => DB::raw('reserved_tokens + '.$target->reserveInputTokens),
                'updated_at' => now(),
            ]);

        return $updated === 1 ? $target->reserveInputTokens : 0;
    }

    private function commit(AiDailyUsageTarget $target, int $held, ?int $inputTokens): void
    {
        $this->ensureRow($target);

        $actual = $inputTokens ?? 0;
        $values = [
            'input_tokens' => DB::raw('input_tokens + '.$actual),
            'request_count' => DB::raw('request_count + 1'),
            'updated_at' => now(),
        ];

        if ($held > 0) {
            $values['reserved_tokens'] = DB::raw('reserved_tokens - '.$held);
        }

        $this->usage($target)->update($values);
    }

    private function release(AiDailyUsageTarget $target, int $held): void
    {
        if ($held <= 0) {
            return;
        }

        $this->usage($target)->update([
            'reserved_tokens' => DB::raw('reserved_tokens - '.$held),
            'updated_at' => now(),
        ]);
    }

    private function ensureRow(AiDailyUsageTarget $target): void
    {
        AiKeyGroupUsageDaily::query()->insertOrIgnore([
            'api_key_id' => $target->apiKeyId,
            'group_id' => $target->groupId,
            'usage_date' => $target->usageDate,
            'input_tokens' => 0,
            'reserved_tokens' => 0,
            'request_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function usage(AiDailyUsageTarget $target): AiKeyGroupUsageDailyBuilder
    {
        return AiKeyGroupUsageDaily::query()->forKeyGroupOnDate(
            $target->apiKeyId,
            $target->groupId,
            $target->usageDate,
        );
    }
}
