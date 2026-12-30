<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Middleware;

use Ayush404\Typo3CrmIntegration\Configuration\CrmSettings;
use Ayush404\Typo3CrmIntegration\Service\WebhookSignatureVerifier;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Psr\Log\NullLogger;
use TYPO3\CMS\Core\Http\JsonResponse;

/**
 * Receives CRM webhooks at POST /crm/webhook
 * (registered in Configuration/RequestMiddlewares.php).
 *
 * Flow: check path + method -> verify HMAC signature over the RAW
 * body -> parse JSON -> handle event type -> answer 202 quickly.
 *
 * Important webhook rules implemented here:
 *  - Verify the signature before trusting anything in the payload.
 *  - Answer fast; do slow work (DB updates, mails) via scheduler /
 *    queue, not inside the webhook request.
 *  - Never log the payload (it contains personal data). Log the
 *    event type only.
 *  - Be idempotent: CRMs retry webhooks, so handling the same
 *    event twice must be harmless in your handler code.
 */
final class CrmWebhookMiddleware implements MiddlewareInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    public const WEBHOOK_PATH = '/crm/webhook';

    public function __construct(
        private readonly WebhookSignatureVerifier $verifier,
        private readonly ?CrmSettings $settings = null,
    ) {
        $this->logger = new NullLogger();
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($request->getUri()->getPath() !== self::WEBHOOK_PATH) {
            return $handler->handle($request);
        }
        if (strtoupper($request->getMethod()) !== 'POST') {
            return new JsonResponse(['error' => 'Method not allowed'], 405);
        }

        $rawBody = (string)$request->getBody();
        $settings = $this->settings ?? CrmSettings::fromEnvironment();
        $timestampHeader = $request->getHeaderLine('X-CRM-Timestamp');
        $timestamp = $timestampHeader !== '' && ctype_digit($timestampHeader) ? (int)$timestampHeader : null;

        $valid = $this->verifier->isValid(
            $rawBody,
            $request->getHeaderLine('X-CRM-Signature'),
            $settings->requireWebhookSecret(),
            $timestamp,
        );
        if (!$valid) {
            $this->logger->warning('CRM webhook rejected: invalid signature');
            return new JsonResponse(['error' => 'Invalid signature'], 401);
        }

        $event = json_decode($rawBody, true);
        if (!is_array($event)) {
            return new JsonResponse(['error' => 'Invalid JSON'], 400);
        }

        $eventType = is_string($event['type'] ?? null) ? $event['type'] : 'unknown';
        $this->logger->info('CRM webhook received', ['event_type' => $eventType]);
        $this->handleEvent($eventType, $event);

        return new JsonResponse(['status' => 'accepted'], 202);
    }

    /**
     * TODO (project code): react to CRM events, e.g.
     *  - contact.updated  -> update local lead status
     *  - contact.deleted  -> erase local copy (GDPR Art. 17)
     *  - deal.stageChanged -> notify sales / update a TYPO3 record
     *
     * Keep this fast and idempotent; queue heavy work.
     *
     * @param array<string, mixed> $event
     */
    private function handleEvent(string $eventType, array $event): void
    {
        // Example skeleton - intentionally does nothing by default
        // so installing the extension never changes data on its own.
        match ($eventType) {
            'contact.updated', 'contact.deleted', 'deal.stageChanged' => null,
            default => null,
        };
    }
}
