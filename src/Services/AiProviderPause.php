<?php

namespace SecondBrain\AI\Services;

use Illuminate\Support\Facades\Cache;
use SecondBrain\AI\Events\AiProviderPaused;
use SecondBrain\AI\Support\AiErrorDetail;

final class AiProviderPause
{
    public function paused(string $provider): bool
    {
        return Cache::has($this->pauseKey($provider));
    }

    public function failed(string $provider, string $detail): void
    {
        $minutes = $this->minutes();
        $key = $this->errorsKey($provider);
        Cache::add($key, 0, now()->addMinutes($minutes));

        if (Cache::increment($key) < $this->errorsToPause()) {
            return;
        }

        Cache::forget($key);
        Cache::put($this->pauseKey($provider), true, now()->addMinutes($minutes));
        AiProviderPaused::dispatch($provider, $minutes, AiErrorDetail::clean($detail));
    }

    public function succeeded(string $provider): void
    {
        Cache::forget($this->errorsKey($provider));
    }

    private function errorsToPause(): int
    {
        return max(1, (int) config('ai.failover.errors_to_pause', 1));
    }

    private function minutes(): int
    {
        return max(1, (int) config('ai.failover.pause_minutes', 30));
    }

    private function pauseKey(string $provider): string
    {
        return "ai:failover:paused:{$provider}";
    }

    private function errorsKey(string $provider): string
    {
        return "ai:failover:errors:{$provider}";
    }
}
