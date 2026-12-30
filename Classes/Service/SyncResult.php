<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Service;

/**
 * Outcome of one LeadSyncService::sync() call.
 * Contains no personal data, so it is safe to log / flash-message.
 */
final class SyncResult
{
    public const STATUS_SYNCED = 'synced';
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SKIPPED_NO_CONSENT = 'skipped_no_consent';
    public const STATUS_SKIPPED_INVALID = 'skipped_invalid';
    public const STATUS_FAILED = 'failed';

    private function __construct(
        public readonly string $status,
        public readonly string $crmId = '',
        public readonly string $message = '',
    ) {
    }

    public static function synced(string $crmId): self
    {
        return new self(self::STATUS_SYNCED, $crmId);
    }

    public static function queued(string $message = 'CRM unreachable, lead queued for scheduler retry.'): self
    {
        return new self(self::STATUS_QUEUED, '', $message);
    }

    public static function skippedNoConsent(): self
    {
        return new self(self::STATUS_SKIPPED_NO_CONSENT, '', 'No consent given - lead was not sent to the CRM.');
    }

    public static function skippedInvalid(): self
    {
        return new self(self::STATUS_SKIPPED_INVALID, '', 'Lead data invalid (email) - not sent to the CRM.');
    }

    public static function failed(string $message): self
    {
        return new self(self::STATUS_FAILED, '', $message);
    }

    public function isSynced(): bool
    {
        return $this->status === self::STATUS_SYNCED;
    }
}
