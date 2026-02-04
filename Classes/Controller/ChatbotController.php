<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Controller;

use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\FormProtection\FormProtectionFactory;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Aistea\SiteChatbot\Security\RateLimiter;
use Aistea\SiteChatbot\Service\ChatService;

final class ChatbotController extends ActionController
{
    public function __construct(
        private readonly ChatService $chatService,
        private readonly RateLimiter $rateLimiter,
        private readonly Registry $registry
    ) {
    }

    public function showAction(): ResponseInterface
    {
        $apiTypeNum = (int)($this->settings['apiTypeNum'] ?? 168486);
        $csrfToken = $this->getFormProtection()->generateToken('site_chatbot', 'chat');

        $this->view->assignMultiple([
            'apiTypeNum' => $apiTypeNum,
            'csrfToken' => $csrfToken,
            'quickChips' => $this->parseQuickChips($this->getQuickChipsRaw()),
        ]);

        return new HtmlResponse($this->view->render());
    }

    public function chatAction(): ResponseInterface
    {
        $data = $this->getRequestData();
        $question = trim((string)($data['question'] ?? ''));
        $csrfToken = (string)($data['csrfToken'] ?? '');

        if ($question === '' || mb_strlen($question) > 1000) {
            return new JsonResponse(['error' => 'Ungültige Frage.'], 400);
        }

        if (!$this->getFormProtection()->validateToken($csrfToken, 'site_chatbot', 'chat')) {
            return new JsonResponse(['error' => 'Ungültiges Token.'], 403);
        }

        $ip = $this->getClientIp();
        if (!$this->rateLimiter->isAllowed($ip)) {
            return new JsonResponse(['error' => 'Zu viele Anfragen. Bitte später erneut versuchen.'], 429);
        }

        $response = $this->chatService->ask($question, sha1($ip));
        return new JsonResponse($response->toArray());
    }

    private function getRequestData(): array
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if ($request instanceof \Psr\Http\Message\ServerRequestInterface) {
            $parsed = $request->getParsedBody();
            if (is_array($parsed)) {
                return $parsed;
            }
            if (is_object($parsed)) {
                return (array)$parsed;
            }
            $bodyStream = $request->getBody();
            if ($bodyStream->isSeekable()) {
                $bodyStream->rewind();
            }
            $body = (string)$bodyStream;
            if ($body !== '') {
                $json = json_decode($body, true);
                if (is_array($json)) {
                    return $json;
                }
            }
        }
        return $_POST ?? [];
    }

    private function getClientIp(): string
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if ($request instanceof \Psr\Http\Message\ServerRequestInterface) {
            $serverParams = $request->getServerParams();
            $forwarded = $serverParams['HTTP_X_FORWARDED_FOR'] ?? '';
            if ($forwarded !== '') {
                return trim(explode(',', $forwarded)[0]);
            }
            return (string)($serverParams['REMOTE_ADDR'] ?? 'unknown');
        }
        return 'unknown';
    }

    private function getFormProtection()
    {
        $factory = GeneralUtility::makeInstance(FormProtectionFactory::class);
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;

        if (method_exists($factory, 'createFromRequest') && $request instanceof \Psr\Http\Message\ServerRequestInterface) {
            return $factory->createFromRequest($request);
        }
        if (method_exists(FormProtectionFactory::class, 'get')) {
            return FormProtectionFactory::get();
        }
        if (method_exists($factory, 'getFormProtection')) {
            return $factory->getFormProtection();
        }
        if (method_exists(FormProtectionFactory::class, 'create')) {
            return FormProtectionFactory::create();
        }
        if (method_exists($factory, 'create')) {
            return $factory->create();
        }

        throw new \RuntimeException('No compatible FormProtectionFactory method available.');
    }

    private function parseQuickChips(string $raw): array
    {
        $lines = preg_split('/\\r?\\n/u', $raw) ?: [];
        $chips = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = explode('|', $line, 2);
            $label = trim($parts[0] ?? '');
            if ($label === '') {
                continue;
            }
            $question = trim($parts[1] ?? '') ?: $label;
            $chips[] = [
                'label' => $label,
                'question' => $question,
            ];
        }
        return $chips;
    }

    private function getQuickChipsRaw(): string
    {
        $override = (string)$this->registry->get('site_chatbot', 'quick_chips', '');
        if ($override !== '') {
            return $override;
        }
        return (string)($this->settings['quickChips'] ?? '');
    }


}
