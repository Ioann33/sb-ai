<?php

namespace SecondBrain\AI\Tests\Unit;

use SecondBrain\AI\Contracts\AIClientInterface;
use SecondBrain\AI\DTOs\AiChatResult;
use SecondBrain\AI\Services\AiClientFactory;
use SecondBrain\AI\Services\AiCurrentKeyUsage;
use SecondBrain\AI\Services\AiProviderPause;
use SecondBrain\AI\Services\AIService;
use SecondBrain\Core\DTOs\MessageDTO;
use SecondBrain\AI\Tests\TestCase;

class AIServiceTest extends TestCase
{
    public function test_delegates_to_client(): void
    {
        $client = new class implements AIClientInterface
        {
            public function chat(array $messages, ?string $systemPrompt = null, ?array $responseFormat = null): AiChatResult
            {
                return new AiChatResult(text: 'mocked reply', inputTokens: 12);
            }
        };

        config(['ai.clients.openai.billing' => false]);

        $service = new AIService($client, new AiClientFactory(), new AiCurrentKeyUsage(), new AiProviderPause());

        $reply = $service->chat([new MessageDTO('user', 'Hello')]);

        $this->assertSame('mocked reply', $reply);
    }

    public function test_client_is_resolvable_from_container(): void
    {
        $this->assertInstanceOf(AIClientInterface::class, app(AIClientInterface::class));
        $this->assertInstanceOf(AIService::class, app(AIService::class));
    }
}
