<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Service;

interface OpenAiClientInterface
{
    /**
     * @param array<int, array<string, mixed>> $messages
     */
    public function chat(array $messages, string $model, string $apiKey, int $maxTokens = 400): string;
}
