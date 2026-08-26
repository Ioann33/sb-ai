<?php

namespace SecondBrain\AI\Console;

use Illuminate\Console\Command;
use SecondBrain\AI\Services\AIService;
use SecondBrain\Core\DTOs\MessageDTO;

class AITestCommand extends Command
{
    protected $signature = 'ai:test
                            {message? : Message to send to AI}
                            {--ping : Only check that AIService is wired, without calling the provider API}';

    protected $description = 'Test AIService — verify wiring or send a message to the active AI client';

    public function handle(AIService $ai): int
    {
        if ($this->option('ping')) {
            $this->info('AIService is registered and ready.');
            $this->line('Active client: '.config('ai.active_client', 'openai'));
            $this->line('Model: '.config('ai.client.model', ''));

            return self::SUCCESS;
        }

        if (empty(config('ai.client.api_key'))) {
            $this->error('Active AI client API key is not configured in admin settings.');
            $this->line('Use --ping to verify wiring without an API call.');

            return self::FAILURE;
        }

        $message = (string) ($this->argument('message') ?? 'Say "OK" if you receive this message.');

        $this->info('Sending to '.config('ai.active_client', 'openai').'...');
        $this->line("Message: {$message}");

        try {
            $reply = $ai->chat(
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
}
