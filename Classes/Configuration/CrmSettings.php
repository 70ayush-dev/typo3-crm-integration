<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Configuration;

use Ayush404\Typo3CrmIntegration\Exception\ConfigurationException;

/**
 * Reads CRM configuration from environment variables only.
 *
 * Secrets (API key, webhook secret) must never be committed to git,
 * stored in TypoScript, or typed into the TYPO3 backend. Set them in
 * the server environment / project .env file instead:
 *
 *   CRM_API_BASE_URL    e.g. https://api.hubapi.com
 *   CRM_API_KEY         private-app token / API key / OAuth access token
 *   CRM_WEBHOOK_SECRET  shared secret for HMAC webhook verification
 *   CRM_PROVIDER        generic | hubspot | salesforce (default: generic)
 */
final class CrmSettings
{
    public const PROVIDER_GENERIC = 'generic';
    public const PROVIDER_HUBSPOT = 'hubspot';
    public const PROVIDER_SALESFORCE = 'salesforce';

    private function __construct(
        public readonly string $apiBaseUrl,
        public readonly string $apiKey,
        public readonly string $webhookSecret,
        public readonly string $provider,
    ) {
    }

    public static function fromEnvironment(): self
    {
        $baseUrl = rtrim(self::env('CRM_API_BASE_URL'), '/');
        $apiKey = self::env('CRM_API_KEY');
        $webhookSecret = self::env('CRM_WEBHOOK_SECRET');
        $provider = strtolower(self::env('CRM_PROVIDER') ?: self::PROVIDER_GENERIC);

        if ($baseUrl === '') {
            throw new ConfigurationException('CRM_API_BASE_URL environment variable is not set.');
        }
        if (!str_starts_with($baseUrl, 'https://') && !str_contains($baseUrl, '://localhost')) {
            // Personal data must never travel over plain HTTP.
            throw new ConfigurationException('CRM_API_BASE_URL must use https:// (localhost is allowed for local development).');
        }
        if (!in_array($provider, [self::PROVIDER_GENERIC, self::PROVIDER_HUBSPOT, self::PROVIDER_SALESFORCE], true)) {
            throw new ConfigurationException('CRM_PROVIDER must be one of: generic, hubspot, salesforce.');
        }

        return new self($baseUrl, $apiKey, $webhookSecret, $provider);
    }

    /**
     * For tests / explicit wiring. Prefer fromEnvironment() in production.
     */
    public static function fromArray(string $apiBaseUrl, string $apiKey, string $webhookSecret, string $provider = self::PROVIDER_GENERIC): self
    {
        return new self(rtrim($apiBaseUrl, '/'), $apiKey, $webhookSecret, $provider);
    }

    public function requireApiKey(): string
    {
        if ($this->apiKey === '') {
            throw new ConfigurationException('CRM_API_KEY environment variable is not set.');
        }
        return $this->apiKey;
    }

    public function requireWebhookSecret(): string
    {
        if ($this->webhookSecret === '') {
            throw new ConfigurationException('CRM_WEBHOOK_SECRET environment variable is not set.');
        }
        return $this->webhookSecret;
    }

    private static function env(string $name): string
    {
        $value = getenv($name);
        if ($value === false || $value === '') {
            $value = $_ENV[$name] ?? $_SERVER[$name] ?? '';
        }
        return trim((string)$value);
    }
}
