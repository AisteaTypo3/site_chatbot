<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Repository;

use Doctrine\DBAL\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Aistea\SiteChatbot\Retrieval\FulltextQueryBuilder;

final class ChunkRepository
{
    private const TABLE = 'tx_sitechatbot_chunk';

    public function __construct(private readonly FulltextQueryBuilder $fulltextQueryBuilder)
    {
    }

    public function getConnection(): Connection
    {
        return GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable(self::TABLE);
    }

    public function deleteByDocUid(int $docUid): void
    {
        $this->getConnection()->delete(self::TABLE, ['doc_uid' => $docUid]);
    }

    public function insertMany(array $rows): void
    {
        if ($rows === []) {
            return;
        }
        $connection = $this->getConnection();
        foreach ($rows as $row) {
            $connection->insert(self::TABLE, $row);
        }
    }

    public function countAll(): int
    {
        $qb = $this->getConnection()->createQueryBuilder();
        return (int)$qb->selectLiteral('COUNT(*)')
            ->from(self::TABLE)
            ->executeQuery()
            ->fetchOne();
    }

    public function truncateAll(): void
    {
        $this->getConnection()->executeStatement('TRUNCATE TABLE ' . self::TABLE);
    }

    public function deleteOrphanChunks(): void
    {
        $sql = 'DELETE c FROM ' . self::TABLE . ' c LEFT JOIN tx_sitechatbot_doc d ON c.doc_uid = d.uid WHERE d.uid IS NULL';
        $this->getConnection()->executeStatement($sql);
    }

    public function findTopChunks(string $query, int $topK): array
    {
        $built = $this->fulltextQueryBuilder->build($query, $topK);
        return $this->getConnection()->executeQuery($built['sql'], $built['params'], $built['types'])->fetchAllAssociative();
    }

    public function findTopDocsLike(string $query, int $limit): array
    {
        $qb = $this->getConnection()->createQueryBuilder();
        $qb->select('d.uid', 'd.title', 'd.url', 'd.page_id', 'd.sys_language_uid')
            ->from('tx_sitechatbot_doc', 'd')
            ->where(
                $qb->expr()->like('d.title', $qb->createNamedParameter('%' . $query . '%'))
            )
            ->setMaxResults($limit);

        return $qb->executeQuery()->fetchAllAssociative();
    }

    public function findLatest(int $limit = 10): array
    {
        $qb = $this->getConnection()->createQueryBuilder();
        return $qb->select('c.uid', 'c.doc_uid', 'c.chunk_index', 'c.content', 'c.tokens_estimate')
            ->addSelect('d.title', 'd.url', 'd.page_id', 'd.sys_language_uid')
            ->from(self::TABLE, 'c')
            ->innerJoin('c', 'tx_sitechatbot_doc', 'd', 'c.doc_uid = d.uid')
            ->orderBy('c.uid', 'DESC')
            ->setMaxResults($limit)
            ->executeQuery()
            ->fetchAllAssociative();
    }
}
