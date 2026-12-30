<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Service;

use Ayush404\Typo3CrmIntegration\Exception\CrmApiException;

interface CrmClientInterface
{
    /**
     * Send a JSON request to the CRM REST API.
     *
     * @param array<string, mixed> $payload JSON-encodable body (empty for GET)
     * @return array<string, mixed> Decoded JSON response (empty array if no body)
     * @throws CrmApiException On non-2xx responses or transport errors.
     *                         The exception never contains payload data.
     */
    public function request(string $method, string $path, array $payload = []): array;
}
