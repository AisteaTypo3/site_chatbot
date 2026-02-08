<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Service;

final class ChatResponse
{
    /**
     * @param array<int, array<string, mixed>> $sources
     * @param array<string, mixed> $debug
     */
    public function __construct(
        public readonly string $answer,
        public readonly array $sources,
        public readonly array $debug = []
    ) {
    }

    public function toArray(): array
    {
        $data = [
            'answer' => $this->answer,
            'sources' => $this->sources,
        ];
        if ($this->debug !== []) {
            $data['debug'] = $this->debug;
        }
        return $data;
    }
}
