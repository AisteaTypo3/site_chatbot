<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Service;

final class ChatResponse
{
    /**
     * @param array<int, array<string, mixed>> $sources
     */
    public function __construct(
        public readonly string $answer,
        public readonly array $sources
    ) {
    }

    public function toArray(): array
    {
        return [
            'answer' => $this->answer,
            'sources' => $this->sources,
        ];
    }
}
