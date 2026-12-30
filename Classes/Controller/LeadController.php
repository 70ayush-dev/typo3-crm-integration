<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Controller;

use Ayush404\Typo3CrmIntegration\Domain\Dto\LeadData;
use Ayush404\Typo3CrmIntegration\Service\LeadSyncService;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

/**
 * Example only: shows how a form/controller hands a lead to
 * LeadSyncService. In a real project you would usually call the
 * service from an EXT:form finisher or your existing controller
 * instead of shipping this controller.
 *
 * Note: the consent checkbox must be a real, unchecked-by-default
 * opt-in with a link to the privacy policy. Pre-ticked boxes are
 * not valid consent under GDPR.
 */
final class LeadController extends ActionController
{
    public function __construct(
        private readonly LeadSyncService $leadSyncService,
    ) {
    }

    public function submitAction(
        string $email,
        bool $consent = false,
        string $firstName = '',
        string $lastName = '',
        string $company = '',
        string $phone = '',
    ): ResponseInterface {
        $result = $this->leadSyncService->sync(new LeadData(
            email: $email,
            consent: $consent,
            firstName: $firstName,
            lastName: $lastName,
            company: $company,
            phone: $phone,
            source: 'typo3-form',
            consentAt: $consent ? new \DateTimeImmutable() : null,
        ));

        // Never show CRM internals to the visitor. "Queued" is also
        // a success from the visitor's point of view.
        $this->view->assignMultiple([
            'success' => $result->isSynced() || $result->status === 'queued',
            'status' => $result->status,
        ]);
        return $this->htmlResponse();
    }
}
