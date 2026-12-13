<?php

namespace SecondBrain\AI\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use SecondBrain\AI\Models\AiProviderKey;
use SecondBrain\AI\Tests\TestCase;

class AiProviderKeyBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_call_order_starts_with_the_current_key_then_priority_and_id(): void
    {
        $this->key('gemini', 'other', priority: 0, current: true);
        $this->key('openai', 'disabled', priority: 0, current: false, enabled: false);
        $this->key('openai', 'current', priority: 9, current: true);
        $this->key('openai', 'second', priority: 3, current: false);
        $this->key('openai', 'third', priority: 3, current: false);
        $this->key('openai', 'first', priority: 1, current: false);

        $keys = AiProviderKey::query()->orderedForCall('openai');

        $this->assertSame(['current', 'first', 'second', 'third'], $keys->pluck('label')->all());
        $this->assertSame([0, 1, 2, 3], $keys->keys()->all());
    }

    public function test_call_order_follows_priority_when_the_current_key_is_disabled(): void
    {
        $this->key('openai', 'current', priority: 0, current: true, enabled: false);
        $this->key('openai', 'later', priority: 2, current: false);
        $this->key('openai', 'earlier', priority: 1, current: false);

        $keys = AiProviderKey::query()->orderedForCall('openai');

        $this->assertSame(['earlier', 'later'], $keys->pluck('label')->all());
        $this->assertSame([0, 1], $keys->keys()->all());
    }

    private function key(string $provider, string $label, int $priority, bool $current, bool $enabled = true): void
    {
        AiProviderKey::query()->create([
            'provider' => $provider,
            'label' => $label,
            'api_key' => 'sk-'.$label,
            'priority' => $priority,
            'is_enabled' => $enabled,
            'is_current' => $current,
        ]);
    }
}
