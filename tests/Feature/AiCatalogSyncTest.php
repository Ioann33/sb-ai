<?php

namespace SecondBrain\AI\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use SecondBrain\AI\Models\AiModel;
use SecondBrain\AI\Models\AiModelGroup;
use SecondBrain\AI\Models\AiProviderKey;
use SecondBrain\AI\Tests\TestCase;

class AiCatalogSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_writes_keys_groups_and_models(): void
    {
        $this->sync([
            'gemini' => [
                'keys' => ['main' => 'g-one', 'spare' => 'g-two'],
                'groups' => ['flash' => ['limit' => 1000, 'models' => ['gemini-flash']]],
                'models' => ['gemini-old'],
            ],
        ]);

        $this->assertSame(['g-one', 'g-two'], $this->keysInCallOrder('gemini'));
        $this->assertSame(['main' => true, 'spare' => false], $this->keys('gemini')->pluck('is_current', 'label')->all());
        $group = AiModelGroup::query()->where('code', 'flash')->sole();
        $this->assertSame(1000, $group->daily_input_token_limit);
        $this->assertSame($group->id, $this->model('gemini-flash')->group_id);
        $this->assertNull($this->model('gemini-old')->group_id);
    }

    public function test_running_it_again_follows_the_changed_catalog(): void
    {
        $this->sync(['gemini' => [
            'keys' => ['main' => 'g-one', 'spare' => 'g-two'],
            'groups' => ['flash' => ['limit' => 1000, 'models' => ['gemini-flash']]],
        ]]);

        $this->sync(['gemini' => [
            'keys' => ['new' => 'g-three', 'spare' => 'g-two'],
            'groups' => ['flash' => ['limit' => 5000, 'models' => []]],
            'models' => ['gemini-flash'],
        ]]);

        $this->assertSame(3, AiProviderKey::query()->count());
        $this->assertSame(['g-three', 'g-two'], $this->keysInCallOrder('gemini'));
        $this->assertSame(1, AiProviderKey::query()->where('is_current', true)->count());
        $this->assertSame(5000, AiModelGroup::query()->where('code', 'flash')->sole()->daily_input_token_limit);
        $this->assertNull($this->model('gemini-flash')->group_id);
        $this->assertSame(1, AiModel::query()->count());
    }

    public function test_a_provider_without_keys_keeps_the_keys_it_has(): void
    {
        $this->sync(['openai' => ['keys' => ['main' => 'o-one']]]);
        $this->sync(['openai' => ['models' => ['gpt-x']]]);

        $this->assertSame(['o-one'], $this->keysInCallOrder('openai'));
    }

    public function test_a_new_value_under_the_same_name_replaces_the_key(): void
    {
        $this->sync(['gemini' => ['keys' => ['main' => 'g-old']]]);
        $id = AiProviderKey::query()->sole()->id;

        $this->sync(['gemini' => ['keys' => ['main' => 'g-new']]]);

        $key = AiProviderKey::query()->sole();
        $this->assertSame([$id, 'g-new'], [$key->id, $key->api_key]);
    }

    private function sync(array $catalog): void
    {
        config(['ai.catalog' => $catalog]);
        $this->artisan('ai:catalog')->assertSuccessful();
    }

    private function keys(string $provider)
    {
        return AiProviderKey::query()->forProvider($provider)->orderBy('priority')->get();
    }

    private function keysInCallOrder(string $provider): array
    {
        return AiProviderKey::query()->orderedForCall($provider)->pluck('api_key')->all();
    }

    private function model(string $model): AiModel
    {
        return AiModel::query()->where('model', $model)->sole();
    }
}
