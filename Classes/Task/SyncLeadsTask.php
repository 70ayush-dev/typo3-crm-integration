<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Task;

use Ayush404\Typo3CrmIntegration\Domain\Dto\LeadData;
use Ayush404\Typo3CrmIntegration\Domain\Repository\LeadRepository;
use Ayush404\Typo3CrmIntegration\Service\LeadSyncService;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;
use TYPO3\CMS\Scheduler\Task\AbstractTask;

/**
 * Scheduler task: retries pending/failed leads from the queue table.
 *
 * Create it in the TYPO3 backend under Scheduler > Add task >
 * "CRM: sync pending leads", e.g. every 15 minutes. Make sure the
 * TYPO3 scheduler cron job itself is set up on the server.
 *
 * Scheduler tasks are not created via the DI container on all TYPO3
 * versions, so services are fetched with GeneralUtility::makeInstance
 * (which resolves them from the container).
 */
class SyncLeadsTask extends AbstractTask
{
    /** Batch size, editable in the scheduler task form. */
    public int $batchSize = 50;

    /** Give up after this many attempts per lead. */
    public int $maxAttempts = 5;

    public function execute(): bool
    {
        $repository = GeneralUtility::makeInstance(LeadRepository::class);
        $syncService = GeneralUtility::makeInstance(LeadSyncService::class);
        $persistenceManager = GeneralUtility::makeInstance(PersistenceManager::class);

        $leads = $repository->findRetryable($this->batchSize, $this->maxAttempts);
        $allOk = true;

        foreach ($leads as $lead) {
            $result = $syncService->sync(new LeadData(
                email: $lead->getEmail(),
                consent: $lead->isConsent(),
                firstName: $lead->getFirstName(),
                lastName: $lead->getLastName(),
                company: $lead->getCompany(),
                phone: $lead->getPhone(),
                source: $lead->getSource() !== '' ? $lead->getSource() : 'scheduler-retry',
                consentAt: $lead->getConsentAt(),
            ), queueOnFailure: false);

            if (!$result->isSynced()) {
                $allOk = false;
            }
        }

        $persistenceManager->persistAll();
        return $allOk;
    }

    public function getAdditionalInformation(): string
    {
        return sprintf('Batch size: %d, max attempts per lead: %d', $this->batchSize, $this->maxAttempts);
    }
}
