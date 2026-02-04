<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Repository;

use Doctrine\DBAL\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class ChatLogRepository
{
    private const TABLE = 'tx_sitechatbot_log';

    private function getConnection(): Connection
    {
        return GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable(self::TABLE);
    }

    public function insert(array $data): void
    {
        $this->getConnection()->insert(self::TABLE, $data);
    }
}
