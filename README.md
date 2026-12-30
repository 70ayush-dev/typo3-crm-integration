# TYPO3 CRM Integration (CRM-Schnittstelle)

A small, working TYPO3 extension skeleton that syncs website form leads to a
CRM over its REST API — the pattern behind a **TYPO3 CRM integration**
(German: **TYPO3 CRM-Schnittstelle**). It is provider-agnostic with ready
payload patterns for a generic REST CRM, **HubSpot** and **Salesforce**,
includes an HMAC-verified webhook endpoint, a scheduler retry queue, and
GDPR-conscious defaults (consent gate, secrets in environment variables,
no personal data in logs).

> This is an example / starter extension by [Ayush Singh](https://ayush404.in),
> a personal open-source project. Adapt the field mapping, endpoints and
> webhook handler to your CRM account before using it in production.
> Background article: [TYPO3 CRM integration](https://ayush404.in/lab/typo3-crm-integration/)
> · Deutsch: [TYPO3 CRM-Schnittstelle](https://ayush404.in/de/typo3-crm-schnittstelle/)

## What it does

- **Lead sync** — `LeadSyncService` takes a `LeadData` DTO from your form /
  controller / finisher, checks consent, maps the payload per provider and
  POSTs it to the CRM via TYPO3's `RequestFactory` (Guzzle under the hood,
  respecting TYPO3 HTTP proxy/SSL settings).
- **Retry queue** — every attempt is stored in
  `tx_typo3crmintegration_domain_model_lead` (pending / synced / failed,
  attempts, CRM id, consent timestamp). A **scheduler task** retries
  pending/failed leads, so a CRM outage never loses a lead.
- **Webhooks** — PSR-15 middleware answers `POST /crm/webhook`, verifies the
  `X-CRM-Signature: sha256=<hmac>` header over the raw body (constant-time,
  optional timestamp replay protection), then hands the event to your handler.
- **No secrets in code** — API key and webhook secret come from environment
  variables only. Logs contain method/path/status/event-type only, never
  payloads or email addresses.

## Architecture

```
 Visitor                TYPO3                              CRM
 ───────                ─────                              ───
 form submit ────────►  LeadController / form finisher
                        │  LeadData DTO (consent flag!)
                        ▼
                        LeadSyncService ── consent gate ──► (no consent = stop)
                        │  LeadPayloadMapper (generic|hubspot|salesforce)
                        ▼
                        CrmClient (RequestFactory/Guzzle, Bearer token from env)
                        │ ──────────── POST /contacts ───────────────► CRM API
                        ▼                                            │
                        Lead queue table                             │
                        (pending/synced/failed)                      │
                        ▲                                            │
 Scheduler task ────────┘  retries pending/failed                    │
                                                                     │
 CRM webhook ─────────► CrmWebhookMiddleware                         │
   POST /crm/webhook    HMAC-SHA256 verify ──► handleEvent() ◄───────┘
```

## Compatibility

| Extension | TYPO3        | PHP        | Notes |
|-----------|--------------|------------|-------|
| 1.0.x     | 12.4 LTS     | 8.1 – 8.3  | Primary target |
| 1.0.x     | 13.4 LTS     | 8.2 – 8.4  | Primary target |
| 1.0.x     | 11.5 LTS     | 8.1 only   | This codebase needs PHP 8.1+ (readonly properties, enums-era syntax). TYPO3 11 on PHP 7.4/8.0 is **not** supported — use the suggested `v11` tag/branch approach in CHANGELOG if you must support it. |
| 1.0.x     | 14.x         | 8.2+       | Constraints allow `^14.0`; verify scheduler task registration + TCA `items` format against the v14 docs of your exact release before production use. |

Composer constraints: `typo3/cms-core: ^11.5 || ^12.4 || ^13.4 || ^14.0`,
`php: ^8.1`. Always check the PHP range of your exact TYPO3 release —
TYPO3's own system requirements are the source of truth.

Suggested release tags per TYPO3 major (see CHANGELOG): `v1.0.0` (this
release), then `v11.x` / `v12.x` / `v13.x` / `v14.x` lines if a future
TYPO3 major needs breaking changes.

## Installation

### Option A — clone and use as path repository (recommended for trying it)

```bash
git clone https://github.com/70ayush-dev/typo3-crm-integration.git
```

In your TYPO3 project's `composer.json`:

```json
{
  "repositories": [
    { "type": "path", "url": "../typo3-crm-integration" }
  ],
  "require": {
    "ayush404/typo3-crm-integration": "@dev"
  }
}
```

### Option B — VCS repository (no Packagist needed)

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/70ayush-dev/typo3-crm-integration.git" }
  ]
}
```

```bash
composer require ayush404/typo3-crm-integration:^1.0
```

### Activate

```bash
# Composer mode TYPO3
vendor/bin/typo3 extension:activate typo3_crm_integration   # or via Install Tool
vendor/bin/typo3 database:updateschema                      # creates the lead queue table
vendor/bin/typo3 cache:flush
```

Then include the static TypoScript template **"TYPO3 CRM Integration"**
and set `plugin.tx_typo3crmintegration.settings.storagePid` to a page that
only authorised backend users can access (it will hold personal data).

## Configuration (environment variables)

Copy `.env.example` values into your real environment (server env, project
`.env`, hosting panel). **Never commit real secrets.**

| Variable | Required | Example |
|----------|----------|---------|
| `CRM_API_BASE_URL` | yes | `https://api.hubapi.com` · `https://your-instance.my.salesforce.com/services/data/v60.0` · `https://api.example-crm.com/v1` |
| `CRM_API_KEY` | yes | HubSpot private-app token / generic API key / Salesforce OAuth access token |
| `CRM_WEBHOOK_SECRET` | for webhooks | long random string shared with the CRM |
| `CRM_PROVIDER` | no (default `generic`) | `generic` \| `hubspot` \| `salesforce` |

`CRM_API_BASE_URL` must be `https://` (localhost allowed for local dev) —
personal data must never travel over plain HTTP. Non-secret options
(webhook on/off, batch size, max attempts) live in the extension
configuration (`ext_conf_template.txt`).

## Usage

### Send a lead from your form / controller / finisher

```php
use Ayush404\Typo3CrmIntegration\Domain\Dto\LeadData;
use Ayush404\Typo3CrmIntegration\Service\LeadSyncService;

// $leadSyncService via constructor injection (autowired)
$result = $leadSyncService->sync(new LeadData(
    email: $formValues['email'],
    consent: (bool)$formValues['consent'],   // real, unchecked-by-default opt-in
    firstName: $formValues['firstName'] ?? '',
    lastName: $formValues['lastName'] ?? '',
    company: $formValues['company'] ?? '',
    source: 'contact-form',
    consentAt: new DateTimeImmutable(),
    utm: ['utm_source' => $utmSource ?? ''],
));

if ($result->isSynced()) {
    // CRM record id: $result->crmId
} elseif ($result->status === 'queued') {
    // CRM was unreachable; scheduler will retry. Show success to the visitor.
}
```

Without consent the service returns `skipped_no_consent` and sends nothing —
that gate cannot be bypassed by callers. See
`Classes/Controller/LeadController.php` for a complete example.

### Scheduler retry task

Backend → **Scheduler** → Add task → **"CRM: sync pending leads"**
(e.g. every 15 minutes; batch size + max attempts are editable).
Make sure the TYPO3 scheduler cron job itself runs on the server.

### Webhooks

Point your CRM webhook at:

```
POST https://your-site.example/crm/webhook
X-CRM-Signature: sha256=<HMAC-SHA256 of the raw JSON body with CRM_WEBHOOK_SECRET>
X-CRM-Timestamp: <unix timestamp>        (optional, enables replay protection)
Content-Type: application/json

{"type": "contact.updated", "id": "123"}
```

Invalid signature → `401`, wrong method → `405`, accepted → `202`.
Implement your reactions in `CrmWebhookMiddleware::handleEvent()`
(keep it fast and idempotent — CRMs retry; queue heavy work).

Test locally:

```bash
BODY='{"type":"contact.updated","id":"123"}'
SIG=$(php -r 'echo "sha256=" . hash_hmac("sha256", $argv[1], getenv("CRM_WEBHOOK_SECRET"));' "$BODY")
curl -i -X POST https://your-site.example/crm/webhook \
  -H "Content-Type: application/json" -H "X-CRM-Signature: $SIG" -d "$BODY"
```

## Provider patterns

### Generic REST CRM (`CRM_PROVIDER=generic`)

`POST {CRM_API_BASE_URL}/contacts` with a flat JSON body
(`email`, `first_name`, `company`, `source`, `consent`, `consent_at`,
UTM fields…). Adjust path/fields in `LeadSyncService::buildRequest()` and
`LeadPayloadMapper::toGenericPayload()` to your CRM's API docs.

### HubSpot (`CRM_PROVIDER=hubspot`)

- `CRM_API_BASE_URL=https://api.hubapi.com`, `CRM_API_KEY=` private-app token
  (HubSpot → Settings → Integrations → Private Apps; scope
  `crm.objects.contacts.write`).
- Create: `POST /crm/v3/objects/contacts` with `{"properties": {...}}`
  (implemented). Email is HubSpot's unique contact key: creating an
  existing email returns `409` — for create-or-update use the batch upsert
  endpoint `POST /crm/v3/objects/contacts/batch/upsert` with
  `idProperty: "email"`, or search-then-`PATCH /crm/v3/objects/contacts/{id}`.
- Custom properties (e.g. `lead_source_detail`) must exist in the portal
  first (Settings → Properties), otherwise HubSpot rejects the request.
- Webhooks: HubSpot signs with its app secret (v3 signature:
  HMAC over method+URI+body+timestamp) — adapt
  `WebhookSignatureVerifier` usage in the middleware accordingly.

### Salesforce (`CRM_PROVIDER=salesforce`)

- `CRM_API_BASE_URL=https://your-instance.my.salesforce.com/services/data/v60.0`
  (use your API version), `CRM_API_KEY=` OAuth access token.
- Create Lead: `POST /sobjects/Lead` (implemented; `LastName` and `Company`
  are required by Salesforce, fallbacks are in the mapper).
- Upsert: `PATCH /sobjects/Lead/{ExternalIdField}/{value}` with a custom
  external-ID field (e.g. `Email__c`) to avoid duplicate Leads.
- Token refresh: Salesforce access tokens expire. Production setups use the
  OAuth 2.0 client-credentials / JWT bearer flow and refresh on `401` —
  that flow is org-specific, so it is intentionally not baked in here;
  inject a refreshed token via `CRM_API_KEY` or extend `CrmClient`.
- Respect Salesforce API limits (daily request allocation) — the queue +
  scheduler batch size help you stay in control.

## GDPR / DSGVO notes

This extension is built to support a compliant setup; it does not make
your project compliant by itself. Checklist for the project:

- **Legal basis & consent** — only sync leads with a documented basis
  (usually consent, Art. 6(1)(a) GDPR). The consent checkbox must be
  unchecked by default, next to a privacy-policy link that names the CRM
  and the purpose. Consent timestamp is stored with the queue record
  (accountability, Art. 5(2)).
- **Data minimisation** (Art. 5(1)(c)) — send only fields the CRM needs.
  Empty fields are omitted; don't add form fields "just in case".
- **Processor agreement (AVV / DPA)** — sign a data processing agreement
  (Auftragsverarbeitungsvertrag) with the CRM vendor before sending real
  personal data, and list the CRM in your record of processing activities
  (Verzeichnis von Verarbeitungstätigkeiten) and privacy policy.
- **Third-country transfer** — if the CRM hosts data outside the EU/EEA
  (e.g. US clouds), check the transfer mechanism (EU-US Data Privacy
  Framework certification / SCCs) and document it; prefer EU hosting
  regions where the vendor offers them.
- **Retention** — define how long queue records stay in TYPO3 (e.g. delete
  synced rows after 30–90 days) and implement deletion; the local table is
  a queue/audit aid, not a second CRM. Honour erasure requests
  (Art. 17) in both TYPO3 and the CRM — a `contact.deleted` webhook
  handler is the natural place.
- **No PII in logs** — this code logs status codes and event types only.
  Keep it that way in your handlers; also check TYPO3/Guzzle debug logs
  and error mails in production.
- **Access control** — restrict the storage page and the lead table to the
  backend users who need it (Art. 32). Secrets only in env vars, rotate
  them, and use a least-privilege CRM token (write-contacts scope, not
  full admin).
- **Double opt-in** — for newsletter-style leads, confirm the email
  (double opt-in) before or alongside CRM sync, as required in DE/EU
  practice.

## Project structure

```
Classes/
  Configuration/CrmSettings.php        env-var configuration (no secrets in code)
  Controller/LeadController.php        example form -> LeadSyncService
  Domain/Dto/LeadData.php              lead DTO (+ email hash, validation)
  Domain/Model/Lead.php                queue/audit record (Extbase)
  Domain/Repository/LeadRepository.php find by email hash, find retryable
  Exception/                           CrmApiException, ConfigurationException
  Middleware/CrmWebhookMiddleware.php  POST /crm/webhook, HMAC verification
  Service/CrmClient.php                REST client (TYPO3 RequestFactory)
  Service/LeadPayloadMapper.php        generic / HubSpot / Salesforce payloads
  Service/LeadSyncService.php          consent gate + sync + queue
  Service/WebhookSignatureVerifier.php HMAC-SHA256, replay protection
  Task/SyncLeadsTask.php               scheduler retry task
Configuration/
  Services.yaml, RequestMiddlewares.php, TCA/, TypoScript/
Tests/Unit/Service/                    PHPUnit: payload mapping + HMAC
```

## Tests

```bash
composer install
composer test        # PHPUnit unit tests (payload mapping, HMAC)
composer lint        # php -l on all PHP files
```

The unit tests cover the pure-PHP parts (mapper, signature verifier) and
run without a TYPO3 installation or a CRM account.

## Troubleshooting

| Symptom | Likely cause |
|---------|--------------|
| `CRM_API_BASE_URL environment variable is not set` | Env vars not visible to PHP-FPM/CLI — set them in the real server env or project `.env`, then flush caches. CLI and FPM may have different env. |
| HTTP 401 from CRM | Wrong/expired token. Salesforce tokens expire (refresh flow needed); HubSpot token needs the contacts-write scope. |
| HTTP 409 from HubSpot | Contact with that email already exists — switch to batch upsert (see HubSpot pattern). |
| HTTP 400 from HubSpot | Custom property does not exist in the portal yet. |
| Webhook returns 401 | Signature computed over re-encoded JSON instead of the **raw** body, wrong secret, or timestamp outside the 5-minute tolerance. |
| Leads stay `pending` | Scheduler cron not running, or task not created/active in the Scheduler module. |
| `failed` with HTTP 4xx | Payload/auth problem — retrying won't fix it; check `last_error`, fix mapping/token, then reset status to `pending`. |

## Further reading

- Article: [TYPO3 CRM integration — architecture, costs, GDPR](https://ayush404.in/lab/typo3-crm-integration/)
- Deutsch: [TYPO3 CRM-Schnittstelle](https://ayush404.in/de/typo3-crm-schnittstelle/)
- Need this built for your TYPO3 site? [Hire a TYPO3 developer](https://ayush404.in/hire-typo3-developer/)

## License

MIT — see [LICENSE](LICENSE). Author: Ayush Singh, [ayush404.in](https://ayush404.in).
Personal open-source project; no warranty. Pull requests and issues welcome.
