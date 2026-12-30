<?php

declare(strict_types=1);

defined('TYPO3') or die();

(static function (): void {
    // Scheduler task: retries leads that are still "pending" or "failed".
    // Registration via $GLOBALS works on TYPO3 v11-v13. On v14, verify
    // against the current scheduler docs - the task class itself
    // (AbstractTask + execute()) is unchanged.
    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['scheduler']['tasks']
        [\Ayush404\Typo3CrmIntegration\Task\SyncLeadsTask::class] = [
            'extension' => 'typo3_crm_integration',
            'title' => 'CRM: sync pending leads',
            'description' => 'Pushes pending/failed leads from the local queue table to the CRM REST API. '
                . 'Respects the consent flag; never logs personal data.',
            'additionalFields' => \Ayush404\Typo3CrmIntegration\Task\SyncLeadsTaskAdditionalFieldProvider::class,
        ];
})();
