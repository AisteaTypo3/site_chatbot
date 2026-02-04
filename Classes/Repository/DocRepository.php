<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Repository;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class DocRepository
{
    private const TABLE = 'tx_sitechatbot_doc';

    public function getConnection(): Connection
    {
        return GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable(self::TABLE);
    }

    public function findByPageAndLanguage(int $pageId, int $languageId): ?array
    {
        $qb = $this->getConnection()->createQueryBuilder();
        $row = $qb->select('*')
            ->from(self::TABLE)
            ->where(
                $qb->expr()->eq('page_id', $qb->createNamedParameter($pageId, ParameterType::INTEGER)),
                $qb->expr()->eq('sys_language_uid', $qb->createNamedParameter($languageId, ParameterType::INTEGER))
            )
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();

        return $row ?: null;
    }

    public function upsert(array $data): int
    {
        $connection = $this->getConnection();
        if (!empty($data['uid'])) {
            $uid = (int)$data['uid'];
            unset($data['uid']);
            $connection->update(self::TABLE, $data, ['uid' => $uid]);
            return $uid;
        }
        try {
            $connection->insert(self::TABLE, $data);
            return (int)$connection->lastInsertId(self::TABLE);
        } catch (\Doctrine\DBAL\Exception $e) {
            if (isset($data['page_id'], $data['sys_language_uid'])) {
                $existing = $this->findByPageAndLanguage((int)$data['page_id'], (int)$data['sys_language_uid']);
                if ($existing) {
                    $uid = (int)$existing['uid'];
                    $connection->update(self::TABLE, $data, ['uid' => $uid]);
                    return $uid;
                }
            }
            throw $e;
        }
    }

    public function deleteByUid(int $uid): void
    {
        $this->getConnection()->delete(self::TABLE, ['uid' => $uid]);
    }

    public function deleteByPageIds(array $pageIds): void
    {
        if ($pageIds === []) {
            return;
        }
        $qb = $this->getConnection()->createQueryBuilder();
        $qb->delete(self::TABLE)
            ->where(
                $qb->expr()->in('page_id', $qb->createNamedParameter($pageIds, \Doctrine\DBAL\ArrayParameterType::INTEGER))
            )
            ->executeStatement();
    }

    public function deleteNotInPageIds(array $pageIds): void
    {
        $qb = $this->getConnection()->createQueryBuilder();
        if ($pageIds === []) {
            $qb->delete(self::TABLE)->executeStatement();
            return;
        }
        $qb->delete(self::TABLE)
            ->where(
                $qb->expr()->notIn('page_id', $qb->createNamedParameter($pageIds, \Doctrine\DBAL\ArrayParameterType::INTEGER))
            )
            ->executeStatement();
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

    public function getLastIndexedTimestamp(): int
    {
        $qb = $this->getConnection()->createQueryBuilder();
        $value = $qb->select('MAX(last_indexed)')
            ->from(self::TABLE)
            ->executeQuery()
            ->fetchOne();
        return (int)$value;
    }

    public function findLatest(int $limit = 10): array
    {
        $qb = $this->getConnection()->createQueryBuilder();
        return $qb->select('uid', 'page_id', 'sys_language_uid', 'title', 'url', 'last_indexed', 'page_tstamp')
            ->from(self::TABLE)
            ->orderBy('last_indexed', 'DESC')
            ->setMaxResults($limit)
            ->executeQuery()
            ->fetchAllAssociative();
    }
}
