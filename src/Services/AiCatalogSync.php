<?php

namespace SecondBrain\AI\Services;

use SecondBrain\AI\Models\AiModel;
use SecondBrain\AI\Models\AiModelGroup;
use SecondBrain\AI\Models\AiProviderKey;

final class AiCatalogSync
{
    public function sync(array $catalog): void
    {
        foreach ($catalog as $provider => $entry) {
            $this->syncKeys($provider, $entry['keys'] ?? []);

            foreach ($entry['groups'] ?? [] as $code => $group) {
                $this->syncGroup($provider, $code, $group['limit'], $group['models'] ?? []);
            }

            foreach ($entry['models'] ?? [] as $model) {
                $this->syncModel($provider, $model, null);
            }
        }
    }

    private function syncKeys(string $provider, array $keys): void
    {
        if ($keys === []) {
            return;
        }

        AiProviderKey::query()->forProvider($provider)->exceptLabels(array_keys($keys))
            ->update(['is_current' => false, 'is_enabled' => false]);

        foreach (array_keys($keys) as $index => $label) {
            AiProviderKey::query()->updateOrCreate(
                ['provider' => $provider, 'label' => $label],
                ['api_key' => $keys[$label], 'priority' => $index, 'is_enabled' => true, 'is_current' => $index === 0],
            );
        }
    }

    private function syncGroup(string $provider, string $code, int $limit, array $models): void
    {
        $group = AiModelGroup::query()->updateOrCreate(
            ['provider' => $provider, 'code' => $code],
            ['daily_input_token_limit' => $limit],
        );

        foreach ($models as $model) {
            $this->syncModel($provider, $model, $group->id);
        }
    }

    private function syncModel(string $provider, string $model, ?int $groupId): void
    {
        AiModel::query()->updateOrCreate(['provider' => $provider, 'model' => $model], ['group_id' => $groupId]);
    }
}
