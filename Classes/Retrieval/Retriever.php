<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Retrieval;

use Aistea\SiteChatbot\Repository\ChunkRepository;
use Aistea\SiteChatbot\Utility\QueryExpander;
use Aistea\SiteChatbot\Utility\TextNormalizer;

final class Retriever
{
    public function __construct(
        private readonly ChunkRepository $chunkRepository,
        private readonly TextNormalizer $textNormalizer,
        ?QueryExpander $queryExpander = null
    ) {
        $this->queryExpander = $queryExpander ?? new QueryExpander();
    }

    private readonly QueryExpander $queryExpander;

    /**
     * @return ChunkHit[]
     */
    public function search(string $question, int $topK): array
    {
        $normalized = $this->textNormalizer->normalize($question);
        if ($normalized === '') {
            return [];
        }

        $expanded = $this->queryExpander->expand($normalized);
        $rows = $this->chunkRepository->findTopChunks($expanded, $topK);
        $hits = [];
        foreach ($rows as $row) {
            $hits[] = new ChunkHit(
                (string)$row['content'],
                (float)$row['score'],
                (string)$row['title'],
                (string)$row['url'],
                (int)$row['page_id'],
                (int)$row['sys_language_uid']
            );
        }
        return $hits;
    }
}
