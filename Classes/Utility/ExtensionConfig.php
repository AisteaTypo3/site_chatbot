<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Utility;

use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

final class ExtensionConfig
{
    private array $config;

    public function __construct(ExtensionConfiguration $extensionConfiguration)
    {
        $this->config = $extensionConfiguration->get('site_chatbot') ?? [];
    }

    public function isEnabled(): bool
    {
        return $this->getBool('enable', true);
    }

    public function getOpenAiApiKey(): string
    {
        return (string)$this->getString('openaiApiKey', '');
    }

    public function getOpenAiModel(): string
    {
        return $this->getString('openaiModel', 'gpt-4o-mini');
    }

    public function getRetrievalTopK(): int
    {
        return $this->getInt('retrievalTopK', 10);
    }

    public function getMaxSources(): int
    {
        return $this->getInt('maxSources', 5);
    }

    public function getChunkSize(): int
    {
        return $this->getInt('chunkSize', 2000);
    }

    public function getChunkOverlap(): int
    {
        return $this->getInt('chunkOverlap', 300);
    }

    public function getMinFulltextScore(): float
    {
        return (float)$this->getString('minFulltextScore', '0.0');
    }

    public function getMaxContextChars(): int
    {
        return $this->getInt('maxContextChars', 8000);
    }

    public function getIndexBatchSize(): int
    {
        return $this->getInt('indexBatchSize', 50);
    }

    public function getExcludePageIds(): array
    {
        $raw = (string)$this->getString('excludePageIds', '');
        if ($raw === '') {
            return [];
        }
        return array_values(array_filter(array_map('intval', preg_split('/\s*,\s*/', $raw))));
    }

    public function getExcludeDoktypes(): array
    {
        $raw = (string)$this->getString('excludeDoktypes', '3,4,254,255');
        return array_values(array_filter(array_map('intval', preg_split('/\s*,\s*/', $raw))));
    }

    public function getRateLimitWindow(): int
    {
        return $this->getInt('rateLimitWindow', 60);
    }

    public function getRateLimitMaxRequests(): int
    {
        return $this->getInt('rateLimitMaxRequests', 20);
    }

    public function isChatLogEnabled(): bool
    {
        return $this->getBool('enableChatLog', false);
    }

    public function isExtractiveFallbackEnabled(): bool
    {
        return $this->getBool('enableExtractiveFallback', true);
    }

    public function isForceLlmOnHitsEnabled(): bool
    {
        return $this->getBool('forceLlmOnHits', false);
    }

    public function isDebugEnabled(): bool
    {
        return $this->getBool('enableDebug', false);
    }

    private function getString(string $key, string $default): string
    {
        $value = $this->config[$key] ?? $default;
        return is_string($value) ? $value : (string)$value;
    }

    private function getInt(string $key, int $default): int
    {
        $value = $this->config[$key] ?? $default;
        return (int)$value;
    }

    private function getBool(string $key, bool $default): bool
    {
        $value = $this->config[$key] ?? $default;
        return (bool)$value;
    }
}
