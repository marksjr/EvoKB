<?php

namespace App\Services;

/**
 * Circuit Breaker leve em arquivo para provedores de IA (P1-04).
 * Abre o circuito por $cooldownSeconds após $failureThreshold erros 429/5xx/conexão consecutivos.
 */
class AICircuitBreaker
{
    private string $storageDir;
    private int $failureThreshold;
    private int $cooldownSeconds;

    public function __construct(?string $storageDir = null, int $failureThreshold = 3, int $cooldownSeconds = 60)
    {
        $base = $storageDir ?? ((defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR) . 'storage' . DIRECTORY_SEPARATOR . 'cache');
        $this->storageDir = rtrim($base, DIRECTORY_SEPARATOR);
        $this->failureThreshold = max(1, $failureThreshold);
        $this->cooldownSeconds = max(5, $cooldownSeconds);
    }

    public function isOpen(string $provider, ?int $now = null): bool
    {
        $state = $this->readState($provider);
        $now = $now ?? time();
        $openUntil = (int) ($state['open_until'] ?? 0);
        return $openUntil > $now;
    }

    public function getRetryAfterSeconds(string $provider, ?int $now = null): int
    {
        $state = $this->readState($provider);
        $now = $now ?? time();
        return max(0, (int) ($state['open_until'] ?? 0) - $now);
    }

    public function recordSuccess(string $provider): void
    {
        $file = $this->stateFile($provider);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    public function recordFailure(string $provider, int $httpCode = 0, ?int $now = null): void
    {
        // Abre circuito em falhas transitórias (0 = timeout/cURL, 429 = rate limit, 5xx = erro do provedor)
        if ($httpCode !== 0 && $httpCode !== 429 && $httpCode < 500) {
            return;
        }
        $now = $now ?? time();
        $state = $this->readState($provider);
        $failures = (int) ($state['failures'] ?? 0) + 1;
        $openUntil = (int) ($state['open_until'] ?? 0);

        if ($failures >= $this->failureThreshold) {
            $openUntil = $now + $this->cooldownSeconds;
        }

        $this->writeState($provider, [
            'failures' => $failures,
            'last_code' => $httpCode,
            'last_failure_at' => $now,
            'open_until' => $openUntil,
        ]);
    }

    private function stateFile(string $provider): string
    {
        $safe = preg_replace('/[^a-z0-9_-]/i', '', strtolower($provider)) ?: 'default';
        return $this->storageDir . DIRECTORY_SEPARATOR . 'ai_circuit_' . $safe . '.json';
    }

    /**
     * @return array<string, mixed>
     */
    private function readState(string $provider): array
    {
        $file = $this->stateFile($provider);
        if (!is_file($file)) {
            return [];
        }
        $raw = @file_get_contents($file);
        $data = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($data) ? $data : [];
    }

    /**
     * @param array<string, mixed> $state
     */
    private function writeState(string $provider, array $state): void
    {
        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0755, true);
        }
        @file_put_contents($this->stateFile($provider), json_encode($state), LOCK_EX);
    }
}
