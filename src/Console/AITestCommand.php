<?php

namespace SecondBrain\AI\Console;

use Illuminate\Console\Command;
use SecondBrain\AI\DTOs\AiCallTarget;
use SecondBrain\AI\Services\AIService;
use SecondBrain\AI\Support\AiClientConfig;
use SecondBrain\Core\DTOs\MessageDTO;

class AITestCommand extends Command
{
    protected $signature = 'ai:test
                            {message? : Message to send to AI}
                            {--provider= : Provider to call instead of the active one}
                            {--model= : Model to call; the provider model when omitted}
                            {--profile= : Profile from config ai.profiles}
                            {--ping : Only check that AIService is wired, without calling the provider API}';

    protected $description = 'Test AIService — verify wiring or send a message to the active AI client';

    public function handle(AIService $ai): int
    {
        $target = $this->target();

        if ($this->option('ping')) {
            $this->info('AIService is registered and ready.');
            $this->line('Client: '.$target->provider);
            $this->line('Model: '.$target->model);

            return self::SUCCESS;
        }

        if (empty(AiClientConfig::for($target->provider)['api_key'] ?? '')) {
            $this->error("API key for {$target->provider} is not configured.");
            $this->line('Use --ping to verify wiring without an API call.');

            return self::FAILURE;
        }

        $message = (string) ($this->argument('message') ?? 'Say "OK" if you receive this message.');

        $this->info("Sending to {$target->provider} ({$target->model})...");
        $this->line("Message: {$message}");

        try {
            $reply = $ai->using($target->provider, $target->model)->chat(
                [new MessageDTO('user', $message)],
                'You are a test assistant. Reply briefly.',
            );
        } catch (\Throwable $e) {
            $this->error('AI request failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Reply:');
        $this->line($reply);

        return self::SUCCESS;
    }

    private function target(): AiCallTarget
    {
        if ($this->option('profile')) {
            return AiCallTarget::profile((string) $this->option('profile'));
        }

        if ($this->option('provider')) {
            return AiCallTarget::for((string) $this->option('provider'), $this->option('model') ?: null);
        }

        return AiCallTarget::for(AiClientConfig::activeProvider(), $this->option('model') ?: null);
    }
}
