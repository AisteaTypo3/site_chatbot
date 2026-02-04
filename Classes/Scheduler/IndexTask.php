<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Scheduler;

use TYPO3\CMS\Scheduler\Task\AbstractTask;
use Aistea\SiteChatbot\Utility\IndexServiceFactory;

final class IndexTask extends AbstractTask
{
    public string $mode = 'incremental';

    public function execute(): bool
    {
        $indexService = IndexServiceFactory::create();
        if ($this->mode === 'full') {
            $indexService->fullReindex();
        } else {
            $indexService->incrementalReindex();
        }
        return true;
    }
}
