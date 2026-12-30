<?php

declare(strict_types=1);

namespace Ayush404\Typo3CrmIntegration\Tests\Unit\Service;

use Ayush404\Typo3CrmIntegration\Service\WebhookSignatureVerifier;
use PHPUnit\Framework\TestCase;

final class WebhookSignatureVerifierTest extends TestCase
{
    private const SECRET = 'test-secret-do-not-use-in-production';
    private const BODY = '{"type":"contact.updated","id":"123"}';

    private WebhookSignatureVerifier $verifier;

    protected function setUp(): void
    {
        $this->verifier = new WebhookSignatureVerifier();
    }

    public function testValidSignatureIsAccepted(): void
    {
        $signature = WebhookSignatureVerifier::sign(self::BODY, self::SECRET);
        self::assertTrue($this->verifier->isValid(self::BODY, $signature, self::SECRET));
    }

    public function testValidSignatureWithoutPrefixIsAccepted(): void
    {
        $signature = hash_hmac('sha256', self::BODY, self::SECRET);
        self::assertTrue($this->verifier->isValid(self::BODY, $signature, self::SECRET));
    }

    public function testTamperedBodyIsRejected(): void
    {
        $signature = WebhookSignatureVerifier::sign(self::BODY, self::SECRET);
        self::assertFalse($this->verifier->isValid('{"type":"contact.deleted"}', $signature, self::SECRET));
    }

    public function testWrongSecretIsRejected(): void
    {
        $signature = WebhookSignatureVerifier::sign(self::BODY, 'another-secret');
        self::assertFalse($this->verifier->isValid(self::BODY, $signature, self::SECRET));
    }

    public function testEmptySecretOrSignatureIsRejected(): void
    {
        $signature = WebhookSignatureVerifier::sign(self::BODY, self::SECRET);
        self::assertFalse($this->verifier->isValid(self::BODY, $signature, ''));
        self::assertFalse($this->verifier->isValid(self::BODY, '', self::SECRET));
        self::assertFalse($this->verifier->isValid(self::BODY, 'sha256=not-hex!', self::SECRET));
    }

    public function testTimestampedSignatureWithinToleranceIsAccepted(): void
    {
        $timestamp = time();
        $signature = WebhookSignatureVerifier::sign(self::BODY, self::SECRET, $timestamp);
        self::assertTrue($this->verifier->isValid(self::BODY, $signature, self::SECRET, $timestamp));
    }

    public function testOldTimestampIsRejectedAsReplay(): void
    {
        $timestamp = time() - 3600;
        $signature = WebhookSignatureVerifier::sign(self::BODY, self::SECRET, $timestamp);
        self::assertFalse($this->verifier->isValid(self::BODY, $signature, self::SECRET, $timestamp));
    }
}
