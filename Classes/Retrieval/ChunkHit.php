<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Retrieval;

final class ChunkHit
{
    public function __construct(
        public readonly string $content,
        public readonly float $score,
        public readonly string $title,
        public readonly string $url,
        public readonly int $pageId,
        public readonly int $languageId
    ) {
    }
}
