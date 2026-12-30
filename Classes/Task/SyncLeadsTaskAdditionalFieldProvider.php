<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Task;

use TYPO3\CMS\Scheduler\AbstractAdditionalFieldProvider;
use TYPO3\CMS\Scheduler\Controller\SchedulerModuleController;
use TYPO3\CMS\Scheduler\Task\AbstractTask;

/**
 * Backend form fields for SyncLeadsTask (batch size / max attempts).
 * Follows the classic scheduler additional-fields API (v11-v13);
 * verify against the scheduler docs when moving to a new major.
 */
class SyncLeadsTaskAdditionalFieldProvider extends AbstractAdditionalFieldProvider
{
    /**
     * @param array<string, mixed> $taskInfo
     * @return array<string, array<string, mixed>>
     */
    public function getAdditionalFields(array &$taskInfo, $task, SchedulerModuleController $schedulerModule): array
    {
        if ($task instanceof SyncLeadsTask) {
            $taskInfo['batchSize'] = $task->batchSize;
            $taskInfo['maxAttempts'] = $task->maxAttempts;
        }
        $taskInfo['batchSize'] ??= 50;
        $taskInfo['maxAttempts'] ??= 5;

        return [
            'batchSize' => [
                'code' => '<input type="number" min="1" max="500" class="form-control" '
                    . 'name="tx_scheduler[batchSize]" value="' . (int)$taskInfo['batchSize'] . '">',
                'label' => 'Batch size (leads per run)',
                'cshKey' => '',
                'cshLabel' => '',
            ],
            'maxAttempts' => [
                'code' => '<input type="number" min="1" max="20" class="form-control" '
                    . 'name="tx_scheduler[maxAttempts]" value="' . (int)$taskInfo['maxAttempts'] . '">',
                'label' => 'Max attempts per lead',
                'cshKey' => '',
                'cshLabel' => '',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $submittedData
     */
    public function validateAdditionalFields(array &$submittedData, SchedulerModuleController $schedulerModule): bool
    {
        $submittedData['batchSize'] = max(1, min(500, (int)($submittedData['batchSize'] ?? 50)));
        $submittedData['maxAttempts'] = max(1, min(20, (int)($submittedData['maxAttempts'] ?? 5)));
        return true;
    }

    /**
     * @param array<string, mixed> $submittedData
     */
    public function saveAdditionalFields(array $submittedData, AbstractTask $task): void
    {
        if ($task instanceof SyncLeadsTask) {
            $task->batchSize = (int)$submittedData['batchSize'];
            $task->maxAttempts = (int)$submittedData['maxAttempts'];
        }
    }
}
