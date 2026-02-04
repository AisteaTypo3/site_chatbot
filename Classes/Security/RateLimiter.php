<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Security;

use TYPO3\CMS\Core\Cache\CacheManager;
use Aistea\SiteChatbot\Utility\ExtensionConfig;

class RateLimiter
{
    private const CACHE_NAME = 'sitechatbot_ratelimit';

    public function __construct(
        private readonly CacheManager $cacheManager,
        private readonly ExtensionConfig $config
    ) {
    }

    public function isAllowed(string $ip): bool
    {
        $cache = $this->cacheManager->getCache(self::CACHE_NAME);
        $key = 'ip_' . md5($ip);
        $entry = $cache->get($key);
        $count = is_array($entry) && isset($entry['count']) ? (int)$entry['count'] : 0;

        if ($count >= $this->config->getRateLimitMaxRequests()) {
            return false;
        }

        $count++;
        $cache->set($key, ['count' => $count], [], $this->config->getRateLimitWindow());
        return true;
    }
}
