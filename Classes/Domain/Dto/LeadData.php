<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Domain\Dto;

/**
 * Plain lead data as captured from a form (e.g. EXT:form finisher,
 * a custom controller, or a newsletter signup).
 *
 * Data minimisation (GDPR Art. 5(1)(c)): only put fields here that
 * the CRM actually needs. `consent` must reflect a real, documented
 * opt-in - LeadSyncService refuses to sync without it.
 */
final class LeadData
{
    /**
     * @param array<string, string> $utm UTM parameters, if captured (utm_source, utm_medium, utm_campaign)
     * @param array<string, string> $customFields Extra CRM fields, already allow-listed by your form code
     */
    public function __construct(
        public readonly string $email,
        public readonly bool $consent,
        public readonly string $firstName = '',
        public readonly string $lastName = '',
        public readonly string $company = '',
        public readonly string $phone = '',
        public readonly string $source = 'typo3-form',
        public readonly ?\DateTimeImmutable $consentAt = null,
        public readonly array $utm = [],
        public readonly array $customFields = [],
    ) {
    }

    /**
     * SHA-256 hash of the normalised email. Used for de-duplication
     * lookups so the queue table does not need plain-email searches
     * in logs or reports.
     */
    public function emailHash(): string
    {
        return hash('sha256', strtolower(trim($this->email)));
    }

    public function isValid(): bool
    {
        return filter_var(trim($this->email), FILTER_VALIDATE_EMAIL) !== false;
    }
}
