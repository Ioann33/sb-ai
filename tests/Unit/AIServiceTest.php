<?php

namespace SecondBrain\AI\Tests\Unit;

use SecondBrain\AI\Contracts\AIProviderInterface;
use SecondBrain\AI\Services\AIService;
use SecondBrain\Core\DTOs\MessageDTO;
use Tests\TestCase;

class AIServiceTest extends TestCase
{
    public function test_delegates_to_provider(): void
    {
        $provider = new class implements AIProviderInterface
        {
            public function chat(array $messages, ?string $systemPrompt = null): string
            {
                return 'mocked reply';
            }
        };

        $service = new AIService($provider);

        $reply = $service->chat([new MessageDTO('user', 'Hello')]);

        $this->assertSame('mocked reply', $reply);
    }

    public function test_provider_is_resolvable_from_container(): void
    {
        $this->assertInstanceOf(AIProviderInterface::class, app(AIProviderInterface::class));
        $this->assertInstanceOf(AIService::class, app(AIService::class));
    }
}
