<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Indexing;

final class Chunker
{
    public function chunk(string $text, int $chunkSize, int $overlap): array
    {
        $text = trim($text);
        if ($text === '') {
            return [];
        }

        $blocks = preg_split('/\n{2,}/', $text) ?: [];
        $chunks = [];
        $current = '';

        foreach ($blocks as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }

            if (mb_strlen($block) > $chunkSize) {
                $this->flushChunk($chunks, $current);
                $current = '';
                $chunks = array_merge($chunks, $this->splitLongBlock($block, $chunkSize));
                continue;
            }

            if ($current === '') {
                $current = $block;
                continue;
            }

            if (mb_strlen($current) + 2 + mb_strlen($block) <= $chunkSize) {
                $current .= "\n\n" . $block;
            } else {
                $this->flushChunk($chunks, $current);
                $current = $block;
            }
        }

        $this->flushChunk($chunks, $current);

        if ($overlap > 0 && count($chunks) > 1) {
            $chunks = $this->applyOverlap($chunks, $overlap);
        }

        return $chunks;
    }

    private function flushChunk(array &$chunks, string &$current): void
    {
        $current = trim($current);
        if ($current !== '') {
            $chunks[] = $current;
        }
        $current = '';
    }

    private function splitLongBlock(string $block, int $chunkSize): array
    {
        $chunks = [];
        $offset = 0;
        $length = mb_strlen($block);
        while ($offset < $length) {
            $chunks[] = trim(mb_substr($block, $offset, $chunkSize));
            $offset += $chunkSize;
        }
        return $chunks;
    }

    private function applyOverlap(array $chunks, int $overlap): array
    {
        $result = [];
        $prev = '';
        foreach ($chunks as $chunk) {
            if ($prev !== '') {
                $tail = mb_substr($prev, max(0, mb_strlen($prev) - $overlap));
                $chunk = trim($tail) . "\n\n" . $chunk;
            }
            $result[] = $chunk;
            $prev = $chunk;
        }
        return $result;
    }
}
