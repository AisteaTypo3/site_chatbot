<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Retrieval;

final class ContextBuilder
{
    /**
     * @param ChunkHit[] $hits
     */
    public function build(array $hits, int $maxChars): string
    {
        $chunks = [];
        $used = 0;
        foreach ($hits as $index => $hit) {
            $snippet = trim($hit->content);
            if ($snippet === '') {
                continue;
            }
            $entry = sprintf(
                "[%d] Titel: %s\nURL: %s\nAuszug: %s",
                $index + 1,
                $hit->title,
                $hit->url,
                $snippet
            );
            $entryLen = mb_strlen($entry);
            if ($used + $entryLen > $maxChars) {
                break;
            }
            $chunks[] = $entry;
            $used += $entryLen;
        }

        return implode("\n\n", $chunks);
    }
}
