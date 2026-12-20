<?php

namespace SecondBrain\AI\DTOs;

use InvalidArgumentException;
use SecondBrain\AI\Support\AiClientConfig;

readonly class AiCallTarget
{
    public function __construct(
        public string $provider,
        public string $model,
        public ?string $profile = null,
        public array $fallbacks = [],
    ) {}

    public static function active(): self
    {
        return self::for(AiClientConfig::activeProvider());
    }

    public static function for(string $provider, ?string $model = null): self
    {
        return new self($provider, $model ?? AiClientConfig::model($provider));
    }

    public static function profile(string $name): self
    {
        $profile = config("ai.profiles.{$name}");

        if (! is_array($profile) || empty($profile['provider'])) {
            throw new InvalidArgumentException("Unknown AI profile: {$name}");
        }

        $model = isset($profile['model']) && $profile['model'] !== '' ? (string) $profile['model'] : null;
        $provider = (string) $profile['provider'];

        return new self(
            $provider,
            $model ?? AiClientConfig::model($provider),
            $name,
            array_values(array_map('strval', (array) ($profile['fallback'] ?? []))),
        );
    }
}
