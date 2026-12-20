<?php

namespace SecondBrain\AI\Services;

use Illuminate\Support\Facades\DB;
use SecondBrain\AI\Builders\AiKeyGroupUsageDailyBuilder;
use SecondBrain\AI\DTOs\AiCallTarget;
use SecondBrain\AI\DTOs\AiChatResult;
use SecondBrain\AI\DTOs\AiDailyUsageTarget;
use SecondBrain\AI\Enums\AiProviderKeyAlertReason;
use SecondBrain\AI\Events\AiProviderKeyAlert;
use SecondBrain\AI\Exceptions\AiProviderLimitReached;
use SecondBrain\AI\Models\AiKeyGroupUsageDaily;
use SecondBrain\AI\Models\AiModel;
use SecondBrain\AI\Models\AiModelGroup;
use SecondBrain\AI\Models\AiProviderKey;
use Throwable;

final class AiCurrentKeyUsage
{
    public function record(callable $fallback, callable $onKey, ?AiCallTarget $target = null, bool $forceLastKey = true): AiChatResult
    {
        $target ??= AiCallTarget::active();
        $provider = $target->provider;

        if ($provider === '' || ! filter_var(config("ai.clients.{$provider}.billing"), FILTER_VALIDATE_BOOLEAN)) {
            return $fallback();
        }

        $keys = AiProviderKey::query()->orderedForCall($provider);

        if ($keys->isEmpty()) {
            return $fallback();
        }

        $group = $this->groupFor($target);

        foreach ($keys as $index => $key) {
            $isLast = $index === $keys->count() - 1;
            $forced = $forceLastKey && $isLast;
            $target = $group === null ? null : $this->targetFor($group, $key);
            $held = 0;

            if ($target !== null && ! $this->admit($target, $forced, $held)) {
                if ($isLast && ! $forceLastKey) {
                    $this->alert($key, AiProviderKeyAlertReason::LIMIT, $group);

                    throw new AiProviderLimitReached($provider);
                }

                continue;
            }

            if ($forced && $this->limitReached($target, $held)) {
                $this->alert($key, AiProviderKeyAlertReason::LIMIT, $group);
            }

            try {
                $result = $onKey($key);
            } catch (Throwable $exception) {
                if ($target !== null) {
                    $this->release($target, $held);
                }

                if ($isLast) {
                    $this->alert($key, AiProviderKeyAlertReason::ERROR, $group, $exception->getMessage());

                    throw $exception;
                }

                continue;
            }

            if ($target !== null) {
                $this->commit($target, $held, $result->inputTokens);
            }

            return $result;
        }

        return $fallback();
    }

    private function groupFor(AiCallTarget $target): ?AiModelGroup
    {
        if ($target->model === '') {
            return null;
        }

        $model = AiModel::query()->forProvider($target->provider)->where('model', $target->model)->first();

        if ($model === null || $model->group_id === null) {
            return null;
        }

        return $model->group;
    }

    private function targetFor(AiModelGroup $group, AiProviderKey $key): AiDailyUsageTarget
    {
        return new AiDailyUsageTarget(
            apiKeyId: $key->id,
            groupId: $group->id,
            usageDate: now()->utc()->toDateString(),
            dailyInputTokenLimit: $group->daily_input_token_limit,
            isReserve: $group->is_reserve,
            reserveInputTokens: $group->reserve_input_tokens,
        );
    }

    private function admit(AiDailyUsageTarget $target, bool $isLast, int &$held): bool
    {
        if ($target->isReserve && $target->reserveInputTokens > 0) {
            $held = $this->hold($target);

            return $held > 0 || $isLast;
        }

        $held = 0;

        if (! $isLast && $this->usageAtLimit($target)) {
            return false;
        }

        return true;
    }

    private function limitReached(?AiDailyUsageTarget $target, int $held): bool
    {
        if ($target === null) {
            return false;
        }

        if ($target->isReserve && $target->reserveInputTokens > 0) {
            return $held === 0;
        }

        return $this->usageAtLimit($target);
    }

    private function alert(
        AiProviderKey $key,
        AiProviderKeyAlertReason $reason,
        ?AiModelGroup $group,
        ?string $detail = null,
    ): void {
        AiProviderKeyAlert::dispatch($key->id, $reason, $group?->code, $detail);
    }

    private function usageAtLimit(AiDailyUsageTarget $target): bool
    {
        $usage = $this->usage($target)->first();

        if ($usage === null) {
            return false;
        }

        return $usage->input_tokens + $usage->reserved_tokens >= $target->dailyInputTokenLimit;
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
