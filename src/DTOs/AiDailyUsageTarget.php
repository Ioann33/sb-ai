<?php

namespace SecondBrain\AI\DTOs;

readonly class AiDailyUsageTarget
{
    public function __construct(
        public int $apiKeyId,
        public int $groupId,
        public string $usageDate,
        public int $dailyInputTokenLimit,
        public bool $isReserve,
        public int $reserveInputTokens,
    ) {}
}
