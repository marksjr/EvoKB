<?php

declare(strict_types=1);

use App\Services\ErrorMonitorService;
use PHPUnit\Framework\TestCase;

final class ErrorMonitorServiceTest extends TestCase
{
    public function testScrubContextRedactsSensitiveKeysAndSecrets(): void
    {
        $raw = [
            'username' => 'alice',
            'password' => 'SuperSecret123!',
            'api_key' => 'sk-live-12345',
            'nested' => [
                'csrf_token' => 'abcdef',
                'authorization' => 'Bearer my-secret-jwt-token',
                'note' => 'Connected with Bearer xyz123 and https://user:pass@example.com/db',
            ],
        ];

        $scrubbed = ErrorMonitorService::scrubContext($raw);

        $this->assertSame('alice', $scrubbed['username']);
        $this->assertSame('[REDACTED]', $scrubbed['password']);
        $this->assertSame('[REDACTED]', $scrubbed['api_key']);
        $this->assertSame('[REDACTED]', $scrubbed['nested']['csrf_token']);
        $this->assertSame('[REDACTED]', $scrubbed['nested']['authorization']);
        $this->assertStringNotContainsString('xyz123', $scrubbed['nested']['note']);
        $this->assertStringNotContainsString('user:pass', $scrubbed['nested']['note']);
    }

    public function testParseSentryDsnValidAndInvalid(): void
    {
        $parsed = ErrorMonitorService::parseSentryDsn('https://abc123key@o450.ingest.sentry.io/987654');
        $this->assertNotNull($parsed);
        $this->assertSame('https://o450.ingest.sentry.io/api/987654/envelope/', $parsed['envelope_url']);
        $this->assertSame('abc123key', $parsed['public_key']);
        $this->assertSame('987654', $parsed['project_id']);

        $this->assertNull(ErrorMonitorService::parseSentryDsn(''));
        $this->assertNull(ErrorMonitorService::parseSentryDsn('ftp://key@host/123'));
        $this->assertNull(ErrorMonitorService::parseSentryDsn('https://no-key-host/123'));
        $this->assertNull(ErrorMonitorService::parseSentryDsn('https://key@host/not-numeric'));
    }

    public function testBuildPayloadStripsQueryStringAndIncludesSafeMetadata(): void
    {
        $_SERVER['REQUEST_URI'] = '/auth/reset-password?token=SUPER_SECRET_TOKEN';
        $_SERVER['REQUEST_METHOD'] = 'POST';

        $ex = new RuntimeException('Falha controlada de teste');
        $payload = ErrorMonitorService::buildPayload($ex, ['api_secret' => 'hidden', 'action' => 'unit']);

        $this->assertSame('evo-kb', $payload['app']);
        $this->assertSame(RuntimeException::class, $payload['type']);
        $this->assertSame('/auth/reset-password', $payload['request']['path']);
        $this->assertStringNotContainsString('SUPER_SECRET_TOKEN', json_encode($payload) ?: '');
        $this->assertSame('[REDACTED]', $payload['context']['api_secret']);
        $this->assertSame('unit', $payload['context']['action']);
    }

    public function testWebhookUrlEnforcesHttpsInProduction(): void
    {
        $prev = getenv('APP_ENV');
        putenv('APP_ENV=production');
        try {
            $this->assertTrue(ErrorMonitorService::isAllowedWebhookUrl('https://hooks.example.com/alerts'));
            $this->assertFalse(ErrorMonitorService::isAllowedWebhookUrl('http://hooks.example.com/alerts'));
            $this->assertFalse(ErrorMonitorService::isAllowedWebhookUrl('not-a-url'));
        } finally {
            if ($prev === false) {
                putenv('APP_ENV');
            } else {
                putenv('APP_ENV=' . $prev);
            }
        }
    }

    public function testCspNonceHelpersEscapeAndFormatAttribute(): void
    {
        $GLOBALS['csp_nonce'] = 'abc+123/==';
        $this->assertSame('abc+123/==', cspNonce());
        $this->assertSame(' nonce="abc+123/=="', cspNonceAttr());

        unset($GLOBALS['csp_nonce']);
        $this->assertSame('', cspNonce());
        $this->assertSame('', cspNonceAttr());
    }
}
