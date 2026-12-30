<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Service;

use Ayush404\Typo3CrmIntegration\Configuration\CrmSettings;
use Ayush404\Typo3CrmIntegration\Exception\CrmApiException;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Psr\Log\NullLogger;
use TYPO3\CMS\Core\Http\RequestFactory;

/**
 * Generic REST client for the CRM, built on TYPO3's RequestFactory
 * (which wraps Guzzle and respects TYPO3's HTTP proxy / SSL settings
 * in $GLOBALS['TYPO3_CONF_VARS']['HTTP']).
 *
 * Deliberately provider-agnostic: LeadSyncService decides the path
 * and payload shape per provider (generic / HubSpot / Salesforce).
 *
 * Security rules enforced here:
 *  - API key comes from the environment (CrmSettings), sent as
 *    "Authorization: Bearer <key>", never logged.
 *  - Logs contain method, path and HTTP status only - no payload,
 *    no email addresses, no personal data.
 *  - Base URL must be https:// (enforced in CrmSettings).
 */
final class CrmClient implements CrmClientInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    public function __construct(
        private readonly RequestFactory $requestFactory,
        private readonly ?CrmSettings $settings = null,
    ) {
        $this->logger = new NullLogger();
    }

    public function request(string $method, string $path, array $payload = []): array
    {
        $settings = $this->settings ?? CrmSettings::fromEnvironment();
        $url = $settings->apiBaseUrl . '/' . ltrim($path, '/');
        $method = strtoupper($method);

        $options = [
            'headers' => [
                'Authorization' => 'Bearer ' . $settings->requireApiKey(),
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
            'timeout' => 15,
            'connect_timeout' => 5,
            // We handle error statuses ourselves so the exception
            // message stays free of response-body personal data.
            'http_errors' => false,
        ];
        if ($payload !== [] && $method !== 'GET') {
            $options['body'] = json_encode($payload, JSON_THROW_ON_ERROR);
        }

        try {
            $response = $this->requestFactory->request($url, $method, $options);
        } catch (\Throwable $e) {
            $this->logger->warning('CRM API transport error', ['method' => $method, 'path' => $path]);
            throw new CrmApiException(0, $path, $e);
        }

        $status = $response->getStatusCode();
        $this->logger->info('CRM API request', ['method' => $method, 'path' => $path, 'status' => $status]);

        if ($status < 200 || $status >= 300) {
            throw new CrmApiException($status, $path);
        }

        $body = (string)$response->getBody();
        if ($body === '') {
            return [];
        }
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : [];
    }
}
