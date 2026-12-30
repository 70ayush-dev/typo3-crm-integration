<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * Local queue/audit record for one lead.
 *
 * Why store leads locally at all?
 *  - Retry: if the CRM is down, the scheduler re-syncs pending rows.
 *  - Audit: you can prove when consent was given and when the lead
 *    was transferred (GDPR accountability, Art. 5(2)).
 *  - De-duplication via email_hash.
 *
 * Retention: delete or anonymise rows after your defined period
 * (see README "GDPR / DSGVO notes"). Do not keep them forever.
 */
class Lead extends AbstractEntity
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_SYNCED = 'synced';
    public const STATUS_FAILED = 'failed';

    protected string $email = '';
    protected string $emailHash = '';
    protected string $firstName = '';
    protected string $lastName = '';
    protected string $company = '';
    protected string $phone = '';
    protected string $source = '';
    protected bool $consent = false;
    protected ?\DateTimeImmutable $consentAt = null;
    protected string $status = self::STATUS_PENDING;
    protected string $crmId = '';
    protected int $attempts = 0;
    protected string $lastError = '';
    protected ?\DateTimeImmutable $lastSyncedAt = null;

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getEmailHash(): string
    {
        return $this->emailHash;
    }

    public function setEmailHash(string $emailHash): void
    {
        $this->emailHash = $emailHash;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): void
    {
        $this->firstName = $firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): void
    {
        $this->lastName = $lastName;
    }

    public function getCompany(): string
    {
        return $this->company;
    }

    public function setCompany(string $company): void
    {
        $this->company = $company;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function setPhone(string $phone): void
    {
        $this->phone = $phone;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function setSource(string $source): void
    {
        $this->source = $source;
    }

    public function isConsent(): bool
    {
        return $this->consent;
    }

    public function setConsent(bool $consent): void
    {
        $this->consent = $consent;
    }

    public function getConsentAt(): ?\DateTimeImmutable
    {
        return $this->consentAt;
    }

    public function setConsentAt(?\DateTimeImmutable $consentAt): void
    {
        $this->consentAt = $consentAt;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getCrmId(): string
    {
        return $this->crmId;
    }

    public function setCrmId(string $crmId): void
    {
        $this->crmId = $crmId;
    }

    public function getAttempts(): int
    {
        return $this->attempts;
    }

    public function increaseAttempts(): void
    {
        $this->attempts++;
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }

    public function setLastError(string $lastError): void
    {
        // Error strings come from CrmApiException and contain no
        // personal data by design. Truncate defensively anyway.
        $this->lastError = mb_substr($lastError, 0, 500);
    }

    public function getLastSyncedAt(): ?\DateTimeImmutable
    {
        return $this->lastSyncedAt;
    }

    public function setLastSyncedAt(?\DateTimeImmutable $lastSyncedAt): void
    {
        $this->lastSyncedAt = $lastSyncedAt;
    }
}
