<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Tests\Unit\Service;

use Ayush404\Typo3CrmIntegration\Domain\Dto\LeadData;
use Ayush404\Typo3CrmIntegration\Service\LeadPayloadMapper;
use PHPUnit\Framework\TestCase;

final class LeadPayloadMapperTest extends TestCase
{
    private LeadPayloadMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new LeadPayloadMapper();
    }

    private function lead(array $overrides = []): LeadData
    {
        return new LeadData(
            email: $overrides['email'] ?? '  Jane.Doe@Example.COM ',
            consent: $overrides['consent'] ?? true,
            firstName: $overrides['firstName'] ?? 'Jane',
            lastName: $overrides['lastName'] ?? 'Doe',
            company: $overrides['company'] ?? 'Example GmbH',
            phone: $overrides['phone'] ?? '+49 30 000000',
            source: 'typo3-form',
            consentAt: new \DateTimeImmutable('2026-01-15T10:00:00+01:00'),
            utm: ['utm_source' => 'google', 'utm_medium' => ''],
        );
    }

    public function testGenericPayloadNormalisesEmailAndOmitsEmptyFields(): void
    {
        $payload = $this->mapper->toGenericPayload($this->lead());

        self::assertSame('jane.doe@example.com', $payload['email']);
        self::assertSame('Jane', $payload['first_name']);
        self::assertSame('Example GmbH', $payload['company']);
        self::assertTrue($payload['consent']);
        self::assertSame('2026-01-15T10:00:00+01:00', $payload['consent_at']);
        self::assertSame('google', $payload['utm_source']);
        self::assertArrayNotHasKey('utm_medium', $payload, 'Empty UTM values must be omitted');
    }

    public function testGenericPayloadOmitsEmptyOptionalFields(): void
    {
        $payload = $this->mapper->toGenericPayload($this->lead([
            'firstName' => '',
            'company' => '   ',
            'phone' => '',
        ]));

        self::assertArrayNotHasKey('first_name', $payload);
        self::assertArrayNotHasKey('company', $payload);
        self::assertArrayNotHasKey('phone', $payload);
    }

    public function testHubSpotPayloadShape(): void
    {
        $payload = $this->mapper->toHubSpotPayload($this->lead());

        self::assertArrayHasKey('properties', $payload);
        self::assertSame('jane.doe@example.com', $payload['properties']['email']);
        self::assertSame('Jane', $payload['properties']['firstname']);
        self::assertSame('Doe', $payload['properties']['lastname']);
        self::assertSame('NEW', $payload['properties']['hs_lead_status']);
    }

    public function testSalesforcePayloadShapeAndRequiredFieldFallbacks(): void
    {
        $payload = $this->mapper->toSalesforcePayload($this->lead([
            'lastName' => '',
            'company' => '',
        ]));

        self::assertSame('jane.doe@example.com', $payload['Email']);
        self::assertSame('(not provided)', $payload['LastName'], 'Salesforce Lead requires LastName');
        self::assertSame('(not provided)', $payload['Company'], 'Salesforce Lead requires Company');
        self::assertSame('Web', $payload['LeadSource']);
        self::assertSame('Jane', $payload['FirstName']);
    }

    public function testEmailHashIsStableAndNormalised(): void
    {
        $a = new LeadData(email: 'Jane.Doe@Example.com', consent: true);
        $b = new LeadData(email: ' jane.doe@example.com ', consent: true);

        self::assertSame($a->emailHash(), $b->emailHash());
        self::assertSame(hash('sha256', 'jane.doe@example.com'), $a->emailHash());
    }
}
