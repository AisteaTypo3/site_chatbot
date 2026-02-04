<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Tests\Unit\Indexing;

use PHPUnit\Framework\TestCase;
use Aistea\SiteChatbot\Indexing\Chunker;

final class ChunkerTest extends TestCase
{
    public function testChunkingRespectsSize(): void
    {
        $text = str_repeat('A', 5000);
        $chunker = new Chunker();
        $chunks = $chunker->chunk($text, 1000, 0);

        $this->assertNotEmpty($chunks);
        foreach ($chunks as $chunk) {
            $this->assertLessThanOrEqual(1000, mb_strlen($chunk));
        }
    }
}
