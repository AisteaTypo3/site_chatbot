<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Service;

use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Http\RequestFactory;

final class OpenAiClient implements OpenAiClientInterface
{
    private const API_URL = 'https://api.openai.com/v1/chat/completions';

    public function __construct(
        private readonly RequestFactory $requestFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    public function chat(array $messages, string $model, string $apiKey, int $maxTokens = 400): string
    {
        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => 0.2,
            'max_tokens' => $maxTokens,
        ];

        $options = [
            'headers' => [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $apiKey,
            ],
            'timeout' => 20,
            'connect_timeout' => 10,
            'body' => json_encode($payload, JSON_THROW_ON_ERROR),
        ];

        $attempts = 0;
        $backoff = 1;
        while ($attempts < 3) {
            $attempts++;
            try {
                $response = $this->requestFactory->request(self::API_URL, 'POST', $options);
                $status = $response->getStatusCode();
                if ($status === 429 || $status >= 500) {
                    $this->logger->warning('OpenAI API transient error', ['status' => $status]);
                    sleep($backoff);
                    $backoff *= 2;
                    continue;
                }
                if ($status < 200 || $status >= 300) {
                    throw new \RuntimeException('OpenAI API error: ' . $status);
                }
                return $this->parseResponse($response);
            } catch (\Throwable $e) {
                if ($attempts >= 3) {
                    throw $e;
                }
                $this->logger->warning('OpenAI API call failed, retrying', ['error' => $e->getMessage()]);
                sleep($backoff);
                $backoff *= 2;
            }
        }

        throw new \RuntimeException('OpenAI API call failed');
    }

    private function parseResponse(\Psr\Http\Message\ResponseInterface $response): string
    {
        $body = (string)$response->getBody();
        $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        $content = $data['choices'][0]['message']['content'] ?? '';
        return trim((string)$content);
    }
}
