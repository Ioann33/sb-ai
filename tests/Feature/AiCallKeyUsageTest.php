<?php

namespace SecondBrain\AI\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use SecondBrain\AI\Models\AiKeyGroupUsageDaily;
use SecondBrain\AI\Models\AiModelGroup;
use SecondBrain\AI\Models\AiProviderKey;
use SecondBrain\AI\Services\AiCallKeyUsage;
use SecondBrain\AI\Tests\TestCase;

class AiCallKeyUsageTest extends TestCase
{
    use RefreshDatabase;

    public function test_uses_the_current_key_while_it_has_room(): void
    {
        $group = $this->group(limit: 40000);
        $current = $this->key('current', priority: 5, current: true);
        $last = $this->key('last', priority: 1, current: false);
        $this->usage($current, $group, 24517);
        $this->usage($last, $group, 75446);

        $this->assertSame(24517, $this->tokens($group));
    }

    public function test_uses_the_next_key_that_still_fits(): void
    {
        $group = $this->group(limit: 1000);
        $current = $this->key('current', priority: 9, current: true);
        $middle = $this->key('middle', priority: 1, current: false);
        $last = $this->key('last', priority: 2, current: false);
        $this->usage($current, $group, 1000);
        $this->usage($middle, $group, 400);
        $this->usage($last, $group, 1000);

        $this->assertSame(400, $this->tokens($group));
    }

    public function test_uses_the_last_key_when_every_key_is_full(): void
    {
        $group = $this->group(limit: 1000);
        $current = $this->key('current', priority: 0, current: true);
        $last = $this->key('last', priority: 1, current: false);
        $this->usage($current, $group, 24517);
        $this->usage($last, $group, 75446);

        $this->assertSame(75446, $this->tokens($group));
    }

    public function test_reserve_skips_a_key_that_cannot_hold_the_next_request(): void
    {
        $group = $this->group(limit: 1000, reserve: true, reserveSize: 200);
        $current = $this->key('current', priority: 0, current: true);
        $next = $this->key('next', priority: 1, current: false);
        $this->usage($current, $group, 900);
        $this->usage($next, $group, 100);

        $this->assertSame(100, $this->tokens($group));
    }

    private function tokens(AiModelGroup $group): int
    {
        return (new AiCallKeyUsage())->inputTokensByGroup(collect([$group]))->get($group->id);
    }

    private function group(int $limit, bool $reserve = false, int $reserveSize = 0): AiModelGroup
    {
        return AiModelGroup::query()->create([
            'provider' => 'openai',
            'code' => 'openai_full',
            'daily_input_token_limit' => $limit,
            'is_reserve' => $reserve,
            'reserve_input_tokens' => $reserveSize,
        ]);
    }

    private function key(string $label, int $priority, bool $current): AiProviderKey
    {
        return AiProviderKey::query()->create([
            'provider' => 'openai',
            'label' => $label,
            'api_key' => 'sk-'.$label,
            'priority' => $priority,
            'is_enabled' => true,
            'is_current' => $current,
        ]);
    }

    private function usage(AiProviderKey $key, AiModelGroup $group, int $tokens): void
    {
        AiKeyGroupUsageDaily::query()->insert([
            'api_key_id' => $key->id,
            'group_id' => $group->id,
            'usage_date' => now()->utc()->toDateString(),
            'input_tokens' => $tokens,
            'reserved_tokens' => 0,
            'request_count' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
