<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Tests\Unit\Retrieval;

use PHPUnit\Framework\TestCase;
use Aistea\SiteChatbot\Retrieval\FulltextQueryBuilder;

final class FulltextQueryBuilderTest extends TestCase
{
    public function testBuildReturnsSqlAndParams(): void
    {
        $builder = new FulltextQueryBuilder();
        $result = $builder->build('frage', 5);

        $this->assertArrayHasKey('sql', $result);
        $this->assertArrayHasKey('params', $result);
        $this->assertArrayHasKey('types', $result);
        $this->assertStringContainsString('MATCH(c.content) AGAINST', $result['sql']);
        $this->assertSame('frage', $result['params']['q']);
        $this->assertSame(5, $result['params']['limit']);
    }
}
