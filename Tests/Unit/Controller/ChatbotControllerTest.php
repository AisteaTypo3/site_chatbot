<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Tests\Unit\Controller;

use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\FormProtection\FormProtectionFactory;
use TYPO3\CMS\Core\Http\ServerRequest;
use Aistea\SiteChatbot\Controller\ChatbotController;
use Aistea\SiteChatbot\Service\ChatResponse;
use Aistea\SiteChatbot\Service\ChatService;
use Aistea\SiteChatbot\Security\RateLimiter;

final class ChatbotControllerTest extends TestCase
{
    public function testChatActionReturnsJson(): void
    {
        $token = FormProtectionFactory::get()->generateToken('site_chatbot', 'chat');
        $request = (new ServerRequest('POST', '/'))
            ->withParsedBody(['question' => 'Test?', 'csrfToken' => $token]);
        $GLOBALS['TYPO3_REQUEST'] = $request;

        $chatService = new class extends ChatService {
            public function __construct() {}
            public function ask(string $question, string $ipHash = ''): ChatResponse
            {
                return new ChatResponse('Antwort', [['title' => 'T', 'url' => 'U', 'score' => 1.0]]);
            }
        };

        $rateLimiter = new class extends RateLimiter {
            public function __construct() {}
            public function isAllowed(string $ip): bool { return true; }
        };

        $controller = new ChatbotController($chatService, $rateLimiter);
        $response = $controller->chatAction();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('Antwort', (string)$response->getBody());
    }
}
