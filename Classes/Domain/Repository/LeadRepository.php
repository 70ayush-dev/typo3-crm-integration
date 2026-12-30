<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Domain\Repository;

use Ayush404\Typo3CrmIntegration\Domain\Model\Lead;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 * @extends Repository<Lead>
 */
class LeadRepository extends Repository
{
    protected $defaultOrderings = [
        'uid' => QueryInterface::ORDER_ASCENDING,
    ];

    public function findOneByEmailHash(string $emailHash): ?Lead
    {
        $query = $this->createQuery();
        $query->getQuerySettings()->setRespectStoragePage(false);
        $query->matching($query->equals('emailHash', $emailHash));
        $result = $query->execute()->getFirst();
        return $result instanceof Lead ? $result : null;
    }

    /**
     * Leads the scheduler should (re)try: pending, or failed with
     * fewer than $maxAttempts attempts. Consent is re-checked in
     * LeadSyncService before anything is sent.
     *
     * @return Lead[]
     */
    public function findRetryable(int $limit = 50, int $maxAttempts = 5): array
    {
        $query = $this->createQuery();
        $query->getQuerySettings()->setRespectStoragePage(false);
        $query->matching(
            $query->logicalAnd(
                $query->equals('consent', true),
                $query->lessThan('attempts', $maxAttempts),
                $query->logicalOr(
                    $query->equals('status', Lead::STATUS_PENDING),
                    $query->equals('status', Lead::STATUS_FAILED),
                ),
            )
        );
        $query->setLimit(max(1, $limit));
        /** @var Lead[] $leads */
        $leads = $query->execute()->toArray();
        return $leads;
    }
}
