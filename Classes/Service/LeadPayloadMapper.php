<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Service;

use Ayush404\Typo3CrmIntegration\Domain\Dto\LeadData;

/**
 * Maps a LeadData DTO to the payload shape of each CRM pattern.
 *
 * Pure PHP on purpose: no TYPO3, no HTTP - so it is trivially unit
 * testable (see Tests/Unit/Service/LeadPayloadMapperTest.php).
 * Empty optional fields are omitted instead of sent as "" so an
 * update never wipes existing CRM data with blanks.
 */
final class LeadPayloadMapper
{
    /**
     * Generic REST CRM: POST {CRM_API_BASE_URL}/contacts
     *
     * @return array<string, mixed>
     */
    public function toGenericPayload(LeadData $lead): array
    {
        $payload = [
            'email' => strtolower(trim($lead->email)),
            'source' => $lead->source,
            'consent' => $lead->consent,
        ];
        $this->addIfNotEmpty($payload, 'first_name', $lead->firstName);
        $this->addIfNotEmpty($payload, 'last_name', $lead->lastName);
        $this->addIfNotEmpty($payload, 'company', $lead->company);
        $this->addIfNotEmpty($payload, 'phone', $lead->phone);
        if ($lead->consentAt !== null) {
            $payload['consent_at'] = $lead->consentAt->format(\DateTimeInterface::ATOM);
        }
        foreach ($lead->utm as $key => $value) {
            $this->addIfNotEmpty($payload, $key, (string)$value);
        }
        foreach ($lead->customFields as $key => $value) {
            $this->addIfNotEmpty($payload, $key, (string)$value);
        }
        return $payload;
    }

    /**
     * HubSpot CRM API v3: POST https://api.hubapi.com/crm/v3/objects/contacts
     * Body shape: {"properties": {"email": "...", "firstname": "...", ...}}
     * Create-or-update by email uses the batch upsert endpoint or a
     * search-then-patch flow - see README "HubSpot pattern".
     *
     * @return array{properties: array<string, string>}
     */
    public function toHubSpotPayload(LeadData $lead): array
    {
        $properties = ['email' => strtolower(trim($lead->email))];
        $this->addIfNotEmpty($properties, 'firstname', $lead->firstName);
        $this->addIfNotEmpty($properties, 'lastname', $lead->lastName);
        $this->addIfNotEmpty($properties, 'company', $lead->company);
        $this->addIfNotEmpty($properties, 'phone', $lead->phone);
        $this->addIfNotEmpty($properties, 'hs_lead_status', 'NEW');
        // Custom HubSpot properties must exist in the portal first.
        $this->addIfNotEmpty($properties, 'lead_source_detail', $lead->source);
        foreach ($lead->customFields as $key => $value) {
            $this->addIfNotEmpty($properties, $key, (string)$value);
        }
        return ['properties' => $properties];
    }

    /**
     * Salesforce REST API: POST {instance}/services/data/vXX.0/sobjects/Lead
     * Salesforce Lead requires LastName and Company - fallbacks are
     * applied here and documented so they are easy to change.
     * Upsert by external ID: PATCH .../sobjects/Lead/Email__c/{email}
     * (needs a custom external-ID field) - see README "Salesforce pattern".
     *
     * @return array<string, string>
     */
    public function toSalesforcePayload(LeadData $lead): array
    {
        $payload = [
            'Email' => strtolower(trim($lead->email)),
            'LastName' => trim($lead->lastName) !== '' ? trim($lead->lastName) : '(not provided)',
            'Company' => trim($lead->company) !== '' ? trim($lead->company) : '(not provided)',
            'LeadSource' => 'Web',
        ];
        $this->addIfNotEmpty($payload, 'FirstName', $lead->firstName);
        $this->addIfNotEmpty($payload, 'Phone', $lead->phone);
        foreach ($lead->customFields as $key => $value) {
            $this->addIfNotEmpty($payload, $key, (string)$value);
        }
        return $payload;
    }

    /**
     * @param array<string, mixed> $target
     */
    private function addIfNotEmpty(array &$target, string $key, string $value): void
    {
        $value = trim($value);
        if ($value !== '') {
            $target[$key] = $value;
        }
    }
}
