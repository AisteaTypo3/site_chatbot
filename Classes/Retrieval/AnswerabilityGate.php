<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Retrieval;

final class AnswerabilityGate
{
    public function __construct(private readonly float $minScore)
    {
    }

    /**
     * @param ChunkHit[] $hits
     */
    public function isAnswerable(array $hits): bool
    {
        if ($hits === []) {
            return false;
        }
        $best = $hits[0]->score ?? 0.0;
        return $best >= $this->minScore;
    }
}
