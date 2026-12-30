<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Service;

/**
 * Verifies HMAC-SHA256 webhook signatures.
 *
 * Expected header format (Stripe-style, also used by many CRMs):
 *
 *   X-CRM-Signature: sha256=<hex hmac of the raw request body>
 *
 * If a timestamp header is sent, the signed payload is
 * "<timestamp>.<raw body>" and timestamps older than the tolerance
 * are rejected (replay protection).
 *
 * Pure PHP, constant-time comparison via hash_equals().
 * See Tests/Unit/Service/WebhookSignatureVerifierTest.php.
 */
final class WebhookSignatureVerifier
{
    public function __construct(
        private readonly int $timestampToleranceSeconds = 300,
    ) {
    }

    public function isValid(string $rawBody, string $signatureHeader, string $secret, ?int $timestamp = null): bool
    {
        if ($secret === '' || $signatureHeader === '') {
            return false;
        }

        $signature = trim($signatureHeader);
        if (str_starts_with(strtolower($signature), 'sha256=')) {
            $signature = substr($signature, 7);
        }
        if ($signature === '' || !ctype_xdigit($signature)) {
            return false;
        }

        $signedPayload = $rawBody;
        if ($timestamp !== null) {
            if (abs(time() - $timestamp) > $this->timestampToleranceSeconds) {
                return false;
            }
            $signedPayload = $timestamp . '.' . $rawBody;
        }

        $expected = hash_hmac('sha256', $signedPayload, $secret);
        return hash_equals($expected, strtolower($signature));
    }

    /**
     * Helper for tests and for simulating webhooks locally:
     *   curl -H "X-CRM-Signature: $(php -r '...sign...')" ...
     */
    public static function sign(string $rawBody, string $secret, ?int $timestamp = null): string
    {
        $signedPayload = $timestamp !== null ? $timestamp . '.' . $rawBody : $rawBody;
        return 'sha256=' . hash_hmac('sha256', $signedPayload, $secret);
    }
}
