<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Exception;

/**
 * Thrown when the CRM API returns a non-2xx response or is unreachable.
 *
 * The message deliberately contains only the HTTP status and the API
 * path - never the request payload, so no personal data ends up in
 * logs or error mails.
 */
final class CrmApiException extends \RuntimeException
{
    public function __construct(
        public readonly int $statusCode,
        public readonly string $apiPath,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            sprintf('CRM API request failed: HTTP %d on %s', $statusCode, $apiPath),
            $statusCode,
            $previous,
        );
    }

    public function isRetryable(): bool
    {
        // 429 = rate limited, 5xx = CRM-side problem: worth a scheduler retry.
        // Other 4xx usually mean a payload/auth problem that retrying won't fix.
        return $this->statusCode === 429 || $this->statusCode >= 500 || $this->statusCode === 0;
    }
}
