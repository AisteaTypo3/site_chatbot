<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Scheduler;

use TYPO3\CMS\Scheduler\AdditionalFieldProviderInterface;
use TYPO3\CMS\Scheduler\Task\AbstractTask;

final class IndexTaskAdditionalFieldProvider implements AdditionalFieldProviderInterface
{
    public function getAdditionalFields(array &$taskInfo, $task, \TYPO3\CMS\Scheduler\Controller\SchedulerModuleController $schedulerModuleController): array
    {
        if (!isset($taskInfo['mode'])) {
            $taskInfo['mode'] = $task instanceof IndexTask ? $task->mode : 'incremental';
        }

        $field = '<select name="tx_scheduler[mode]">'
            . '<option value="incremental"' . ($taskInfo['mode'] === 'incremental' ? ' selected' : '') . '>incremental</option>'
            . '<option value="full"' . ($taskInfo['mode'] === 'full' ? ' selected' : '') . '>full</option>'
            . '</select>';

        return [
            'mode' => [
                'code' => $field,
                'label' => 'Index mode (incremental or full)',
            ],
        ];
    }

    public function validateAdditionalFields(array &$submittedData, \TYPO3\CMS\Scheduler\Controller\SchedulerModuleController $schedulerModuleController): bool
    {
        return in_array($submittedData['mode'] ?? '', ['incremental', 'full'], true);
    }

    public function saveAdditionalFields(array $submittedData, AbstractTask $task): void
    {
        if ($task instanceof IndexTask) {
            $task->mode = (string)($submittedData['mode'] ?? 'incremental');
        }
    }
}
