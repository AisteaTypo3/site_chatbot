<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Tests\Unit\Retrieval;

use PHPUnit\Framework\TestCase;
use Aistea\SiteChatbot\Retrieval\AnswerabilityGate;
use Aistea\SiteChatbot\Retrieval\ChunkHit;

final class AnswerabilityGateTest extends TestCase
{
    public function testGateRejectsEmptyHits(): void
    {
        $gate = new AnswerabilityGate(1.0);
        $this->assertFalse($gate->isAnswerable([]));
    }

    public function testGateAcceptsAboveThreshold(): void
    {
        $gate = new AnswerabilityGate(1.0);
        $hits = [new ChunkHit('text', 1.2, 'Title', 'https://example.test', 1, 0)];
        $this->assertTrue($gate->isAnswerable($hits));
    }
}
