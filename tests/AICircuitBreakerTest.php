<?php

declare(strict_types=1);

namespace Tests;

use App\Services\AICircuitBreaker;
use PHPUnit\Framework\TestCase;

final class AICircuitBreakerTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'evokb_cb_' . bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0755, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->tempDir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->tempDir);
    }

    public function testCircuitOpensAfterThresholdAndResetsOnSuccess(): void
    {
        $cb = new AICircuitBreaker($this->tempDir, 3, 60);
        $now = 1_700_000_000;

        $this->assertFalse($cb->isOpen('gemini', $now));
        $cb->recordFailure('gemini', 429, $now);
        $this->assertFalse($cb->isOpen('gemini', $now));
        $cb->recordFailure('gemini', 503, $now);
        $this->assertFalse($cb->isOpen('gemini', $now));
        $cb->recordFailure('gemini', 500, $now);

        $this->assertTrue($cb->isOpen('gemini', $now + 10));
        $this->assertSame(50, $cb->getRetryAfterSeconds('gemini', $now + 10));
        $this->assertFalse($cb->isOpen('gemini', $now + 61));

        $cb->recordSuccess('gemini');
        $this->assertFalse($cb->isOpen('gemini', $now + 10));
    }

    public function testCircuitIgnoresClient4xxExcept429(): void
    {
        $cb = new AICircuitBreaker($this->tempDir, 2, 60);
        $now = 1_700_000_000;
        $cb->recordFailure('openai', 400, $now);
        $cb->recordFailure('openai', 401, $now);
        $this->assertFalse($cb->isOpen('openai', $now));
    }
}
