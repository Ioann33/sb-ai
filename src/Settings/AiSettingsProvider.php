<?php

namespace SecondBrain\AI\Settings;

use SecondBrain\AI\Models\AiModel;
use SecondBrain\Core\Contracts\SettingsDefinitionProviderInterface;
use SecondBrain\Core\Enums\SettingType;
use SecondBrain\Core\Support\SettingDefinition;

final class AiSettingsProvider implements SettingsDefinitionProviderInterface
{
    public function sections(): array
    {
        return [
            'ai' => [
                'title' => 'AI',
                'description' => 'Active AI provider, its model, and whether daily token limits are on.',
                'group' => 'integrations',
            ],
        ];
    }

    public function definitions(): array
    {
        $definitions = [
            SettingDefinition::make(
                section: 'ai',
                group: 'ai',
                key: 'active_client',
                configPath: 'ai.active_client',
                type: SettingType::Select,
                label: 'Active AI client',
                default: 'openai',
                description: 'Provider the app actually calls for analysis and other AI work. Requests use that provider’s current key. Other providers stay unused until selected.',
                options: AiClientCatalog::defaultClientOptions()
            ),
        ];

        foreach (AiClientCatalog::clients() as $clientKey => $client) {
            $definitions = array_merge($definitions, $this->clientSettings($clientKey, $client));
        }

        return $definitions;
    }

    private function clientSettings(string $clientKey, array $client): array
    {
        $modelOptions = $this->modelOptions($clientKey);
        $groupLabel = (string) $client['label'];
        $baseSort = match ($clientKey) {
            'openai' => 10,
            'gemini' => 20,
            'openrouter' => 30,
            default => 0,
        };

        return [
            SettingDefinition::make(
                section: 'ai',
                group: 'ai',
                key: "{$clientKey}_base_url",
                configPath: "ai.clients.{$clientKey}.base_url",
                type: SettingType::String,
                label: 'Base URL',
                default: $client['base_url_default'],
                rules: ['required', 'url', 'max:2048'],
                description: 'API root for '.$groupLabel.' requests (including the version path when the provider requires it). Change only if you use a proxy or a region-specific endpoint.',
                fieldGroup: $groupLabel,
                clientKey: $clientKey,
                sortOrder: $baseSort
            ),
            SettingDefinition::make(
                section: 'ai',
                group: 'ai',
                key: "{$clientKey}_model",
                configPath: "ai.clients.{$clientKey}.model",
                type: SettingType::Select,
                label: 'Model',
                default: $client['model_default'],
                description: 'Model id sent with each '.$groupLabel.' request. Choose one from the catalog. Add a missing id with the form on this page.',
                options: $modelOptions,
                fieldGroup: $groupLabel,
                clientKey: $clientKey,
                sortOrder: $baseSort + 1
            ),
            SettingDefinition::make(
                section: 'ai',
                group: 'ai',
                key: "{$clientKey}_billing",
                configPath: "ai.clients.{$clientKey}.billing",
                type: SettingType::Bool,
                label: 'Daily limits by group',
                default: false,
                description: 'When on, '.$groupLabel.' is set to count input tokens against each model group’s daily limit. Counting is not applied yet. When off, requests use the current key and limits stay off.',
                fieldGroup: $groupLabel,
                clientKey: $clientKey,
                sortOrder: $baseSort + 2
            ),
            SettingDefinition::make(
                section: 'ai',
                group: 'ai',
                key: "{$clientKey}_web_search",
                configPath: "ai.clients.{$clientKey}.web_search",
                type: SettingType::Bool,
                label: 'Web search',
                default: $client['web_search_default'],
                description: 'When enabled, '.$groupLabel.' may use web-search tools for prompts that need live information. Disable to keep answers from the model only.',
                fieldGroup: $groupLabel,
                clientKey: $clientKey,
                sortOrder: $baseSort + 3
            ),
        ];
    }

    private function modelOptions(string $clientKey): array
    {
        return AiModel::query()->forProvider($clientKey)->selectOptions();
    }
}
