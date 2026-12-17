<?php

namespace SecondBrain\AI\Services;

use SecondBrain\AI\Contracts\AIClientInterface;
use SecondBrain\AI\DTOs\AiCallTarget;
use SecondBrain\AI\DTOs\AiChatResult;
use SecondBrain\AI\Models\AiProviderKey;
use SecondBrain\AI\Support\AiClientConfig;

class AIService
{
    private ?AiCallTarget $target = null;

    public function __construct(
        private readonly AIClientInterface $client,
        private readonly AiClientFactory $clients,
        private readonly AiCurrentKeyUsage $usage,
    ) {}

    public function using(string $provider, ?string $model = null): static
    {
        return $this->withTarget(AiCallTarget::for($provider, $model));
    }

    public function profile(string $name): static
    {
        return $this->withTarget(AiCallTarget::profile($name));
    }

    public function chat(array $messages, ?string $systemPrompt = null, ?array $responseFormat = null): string
    {
        return $this->chatWithUsage($messages, $systemPrompt, $responseFormat)->text;
    }

    public function chatWithUsage(array $messages, ?string $systemPrompt = null, ?array $responseFormat = null): AiChatResult
    {
        $target = $this->target ?? AiCallTarget::active();

        return $this->usage->record(
            fn (): AiChatResult => $this->fallbackClient()->chat($messages, $systemPrompt, $responseFormat),
            fn (AiProviderKey $key): AiChatResult => $this->clientFor($target, $key->api_key)->chat($messages, $systemPrompt, $responseFormat),
            $target,
        )->withTarget($target);
    }

    private function withTarget(AiCallTarget $target): static
    {
        $copy = clone $this;
        $copy->target = $target;

        return $copy;
    }

    private function fallbackClient(): AIClientInterface
    {
        return $this->target === null ? $this->client : $this->clientFor($this->target);
    }

    private function clientFor(AiCallTarget $target, ?string $apiKey = null): AIClientInterface
    {
        $config = AiClientConfig::for($target->provider);
        $config['model'] = $target->model;

        if ($apiKey !== null) {
            $config['api_key'] = $apiKey;
        }

        return $this->clients->make($target->provider, $config);
    }
}
