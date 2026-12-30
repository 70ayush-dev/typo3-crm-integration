# Changelog

All notable changes to this extension are documented here.
Format follows [Keep a Changelog](https://keepachangelog.com/),
versions follow [Semantic Versioning](https://semver.org/).

## Compatibility tags (suggested release lines)

One codebase currently covers TYPO3 11.5 (PHP 8.1) / 12.4 / 13.4 / 14.x
via Composer constraints. If a future TYPO3 major forces breaking
changes, split releases by major instead of breaking old installs:

| Tag line | TYPO3 | PHP |
|----------|-------|-----|
| `v11.x` | 11.5 LTS | 8.1 (this code) — PHP 7.4/8.0 would need a backport branch |
| `v12.x` | 12.4 LTS | 8.1 – 8.3 |
| `v13.x` | 13.4 LTS | 8.2 – 8.4 |
| `v14.x` | 14.x | 8.2+ (verify per release) |
| `v1.0.0` | 11.5 / 12.4 / 13.4 / 14.x | 8.1+ (current release) |

## [1.0.0] - 2026-12-30

### Added
- `CrmClient` generic REST client on TYPO3 `RequestFactory`
  (Bearer token from environment, https-only base URL, no PII in logs).
- `LeadSyncService` with consent gate, provider payload mapping
  (generic / HubSpot / Salesforce patterns) and queue persistence.
- `LeadData` DTO, `Lead` domain model + repository, TCA and SQL for the
  lead queue table `tx_typo3crmintegration_domain_model_lead`.
- `CrmWebhookMiddleware`: `POST /crm/webhook` with HMAC-SHA256 signature
  verification (constant-time, optional timestamp replay protection).
- `SyncLeadsTask` scheduler task (+ additional fields provider) retrying
  pending/failed leads with batch size and max attempts.
- Example `LeadController`, TypoScript constants/setup, extension
  configuration template, `.env.example`.
- PHPUnit unit tests for payload mapping and webhook HMAC verification;
  GitHub Actions CI (PHP 8.1–8.4 lint + tests).
- README with compatibility matrix, installation (clone / path / VCS),
  provider patterns, GDPR/DSGVO checklist and troubleshooting.

[1.0.0]: https://github.com/70ayush-dev/typo3-crm-integration/releases/tag/v1.0.0
