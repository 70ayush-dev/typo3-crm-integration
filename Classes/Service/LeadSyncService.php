<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Service;

use Ayush404\Typo3CrmIntegration\Configuration\CrmSettings;
use Ayush404\Typo3CrmIntegration\Domain\Dto\LeadData;
use Ayush404\Typo3CrmIntegration\Domain\Model\Lead;
use Ayush404\Typo3CrmIntegration\Domain\Repository\LeadRepository;
use Ayush404\Typo3CrmIntegration\Exception\CrmApiException;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Psr\Log\NullLogger;

/**
 * Orchestrates one lead sync:
 *
 *   consent gate -> validate -> map payload -> CRM API call
 *        -> persist queue record (synced / pending for retry)
 *
 * Call it from a form finisher, a controller, or the scheduler task.
 * It never throws for expected CRM failures; check the SyncResult.
 */
final class LeadSyncService implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    public function __construct(
        private readonly CrmClientInterface $crmClient,
        private readonly LeadPayloadMapper $mapper,
        private readonly ?LeadRepository $leadRepository = null,
        private readonly ?CrmSettings $settings = null,
    ) {
        $this->logger = new NullLogger();
    }

    public function sync(LeadData $leadData, bool $queueOnFailure = true): SyncResult
    {
        // GDPR: no consent, no transfer. This check comes first and
        // cannot be bypassed by callers.
        if (!$leadData->consent) {
            return SyncResult::skippedNoConsent();
        }
        if (!$leadData->isValid()) {
            return SyncResult::skippedInvalid();
        }

        $settings = $this->settings ?? CrmSettings::fromEnvironment();
        [$method, $path, $payload] = $this->buildRequest($settings->provider, $leadData);

        try {
            $response = $this->crmClient->request($method, $path, $payload);
        } catch (CrmApiException $e) {
            $this->logger->warning('CRM lead sync failed', [
                'provider' => $settings->provider,
                'status' => $e->statusCode,
                'retryable' => $e->isRetryable(),
            ]);
            if ($queueOnFailure && $e->isRetryable()) {
                $this->storeQueueRecord($leadData, Lead::STATUS_PENDING, '', $e->getMessage());
                return SyncResult::queued();
            }
            $this->storeQueueRecord($leadData, Lead::STATUS_FAILED, '', $e->getMessage());
            return SyncResult::failed($e->getMessage());
        }

        $crmId = $this->extractCrmId($settings->provider, $response);
        $this->storeQueueRecord($leadData, Lead::STATUS_SYNCED, $crmId, '');
        return SyncResult::synced($crmId);
    }

    /**
     * Provider endpoints. Adjust paths/fields to your CRM account;
     * the shapes follow the public HubSpot / Salesforce REST docs.
     *
     * @return array{0: string, 1: string, 2: array<string, mixed>}
     */
    private function buildRequest(string $provider, LeadData $leadData): array
    {
        return match ($provider) {
            CrmSettings::PROVIDER_HUBSPOT => [
                'POST',
                '/crm/v3/objects/contacts',
                $this->mapper->toHubSpotPayload($leadData),
            ],
            CrmSettings::PROVIDER_SALESFORCE => [
                'POST',
                '/sobjects/Lead',
                $this->mapper->toSalesforcePayload($leadData),
            ],
            default => [
                'POST',
                '/contacts',
                $this->mapper->toGenericPayload($leadData),
            ],
        };
    }

    /**
     * @param array<string, mixed> $response
     */
    private function extractCrmId(string $provider, array $response): string
    {
        // HubSpot: {"id": "123", "properties": {...}}
        // Salesforce: {"id": "00Q...", "success": true, "errors": []}
        // Generic: {"id": ...} or {"data": {"id": ...}}
        if (isset($response['id'])) {
            return (string)$response['id'];
        }
        if (isset($response['data']['id'])) {
            return (string)$response['data']['id'];
        }
        return '';
    }

    private function storeQueueRecord(LeadData $leadData, string $status, string $crmId, string $error): void
    {
        if ($this->leadRepository === null) {
            return;
        }
        try {
            $lead = $this->leadRepository->findOneByEmailHash($leadData->emailHash()) ?? new Lead();
            $lead->setEmail(strtolower(trim($leadData->email)));
            $lead->setEmailHash($leadData->emailHash());
            $lead->setFirstName($leadData->firstName);
            $lead->setLastName($leadData->lastName);
            $lead->setCompany($leadData->company);
            $lead->setPhone($leadData->phone);
            $lead->setSource($leadData->source);
            $lead->setConsent($leadData->consent);
            $lead->setConsentAt($leadData->consentAt);
            $lead->setStatus($status);
            if ($crmId !== '') {
                $lead->setCrmId($crmId);
            }
            $lead->setLastError($error);
            $lead->increaseAttempts();
            if ($status === Lead::STATUS_SYNCED) {
                $lead->setLastSyncedAt(new \DateTimeImmutable());
            }
            if ($lead->getUid() === null) {
                $this->leadRepository->add($lead);
            } else {
                $this->leadRepository->update($lead);
            }
            // Note: in a form/controller request the Extbase
            // PersistenceManager flushes at the end of the request.
            // The scheduler task flushes explicitly.
        } catch (\Throwable $e) {
            // Queue persistence must never break the visitor-facing
            // form. Log the exception class only (no personal data).
            $this->logger->error('Could not store CRM queue record', ['exception' => $e::class]);
        }
    }
}
