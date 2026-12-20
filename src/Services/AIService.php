<?php

namespace SecondBrain\AI\Services;

use SecondBrain\AI\Contracts\AIClientInterface;
use SecondBrain\AI\DTOs\AiCallTarget;
use SecondBrain\AI\DTOs\AiChatResult;
use SecondBrain\AI\Events\AiProvidersExhausted;
use SecondBrain\AI\Exceptions\AiProviderLimitReached;
use SecondBrain\AI\Exceptions\AiProvidersUnavailable;
use SecondBrain\AI\Models\AiProviderKey;
use SecondBrain\AI\Support\AiClientConfig;
use SecondBrain\AI\Support\AiErrorDetail;
use Throwable;

class AIService
{
    private ?AiCallTarget $target = null;

    public function __construct(
        private readonly AIClientInterface $client,
        private readonly AiClientFactory $clients,
        private readonly AiCurrentKeyUsage $usage,
        private readonly AiProviderPause $pause,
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
        $call = fn (AiCallTarget $to, bool $forceLastKey): AiChatResult => $this->usage->record(
            fn (): AiChatResult => $this->configKeyClient($to)->chat($messages, $systemPrompt, $responseFormat),
            fn (AiProviderKey $key): AiChatResult => $this->clientFor($to, $key->api_key)->chat($messages, $systemPrompt, $responseFormat),
            $to,
            $forceLastKey,
        )->withTarget($to);

        if ($target->fallbacks === []) {
            return $call($target, true);
        }

        return $this->withFailover($target, $call);
    }

    /**
     * @param  callable(AiCallTarget, bool): AiChatResult  $call
     */
    private function withFailover(AiCallTarget $first, callable $call): AiChatResult
    {
        $attempts = [];

        foreach ($this->chain($first) as $name => $target) {
            if ($this->pause->paused($target->provider)) {
                $attempts[$name] = 'paused';

                continue;
            }

            try {
                $result = $call($target, false);
            } catch (AiProviderLimitReached) {
                $attempts[$name] = 'limit';

                continue;
            } catch (Throwable $exception) {
                $this->pause->failed($target->provider, $exception->getMessage());
                $attempts[$name] = AiErrorDetail::clean($exception->getMessage());

                continue;
            }

            $this->pause->succeeded($target->provider);

            return $result;
        }

        $profile = $first->profile ?? $first->provider;
        AiProvidersExhausted::dispatch($profile, $attempts);

        throw new AiProvidersUnavailable($profile, $attempts);
    }

    /** @return array<string, AiCallTarget> each profile once, however the fallbacks point at each other */
    private function chain(AiCallTarget $first): array
    {
        $chain = [$first->profile ?? $first->provider => $first];
        $queue = $first->fallbacks;

        while ($queue !== []) {
            $name = array_shift($queue);

            if (isset($chain[$name])) {
                continue;
            }

            $chain[$name] = AiCallTarget::profile($name);
            array_push($queue, ...$chain[$name]->fallbacks);
        }

        return $chain;
    }

    private function withTarget(AiCallTarget $target): static
    {
        $copy = clone $this;
        $copy->target = $target;

        return $copy;
    }

    private function configKeyClient(AiCallTarget $target): AIClientInterface
    {
        return $this->target === null ? $this->client : $this->clientFor($target);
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
