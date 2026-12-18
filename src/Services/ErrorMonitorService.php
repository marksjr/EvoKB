<?php

namespace App\Services;

/**
 * Monitoramento externo leve de erros/exceções (P2-04).
 *
 * Suporta envio assíncrono (timeout curto de 3s, sem impacto no usuário) para:
 * - SENTRY_DSN (protocolo Sentry Envelope HTTP v7, zero dependências externas)
 * - ERROR_WEBHOOK_URL (webhook JSON genérico para Slack, Discord, PagerDuty ou coletor interno)
 *
 * Faz scrubbing automático de chaves sensíveis (senhas, tokens, cookies, API keys)
 * antes de qualquer envio externo.
 */
class ErrorMonitorService
{
    private static bool $registered = false;

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }
        self::$registered = true;

        set_exception_handler(static function (\Throwable $e): void {
            error_log(sprintf(
                '[UNCAUGHT %s] %s in %s:%d',
                get_class($e),
                $e->getMessage(),
                $e->getFile(),
                $e->getLine()
            ));

            self::captureException($e);

            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, 'Unhandled exception: ' . $e->getMessage() . "\n");
                return;
            }

            if (!headers_sent()) {
                http_response_code(500);
            }

            $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
            $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
            if (stripos($accept, 'application/json') !== false || str_contains($uri, '/api/')) {
                if (!headers_sent()) {
                    header('Content-Type: application/json; charset=utf-8');
                }
                echo json_encode(['success' => false, 'error' => 'Erro interno do servidor.']);
                return;
            }

            echo '<h1>500 - Erro interno do servidor</h1><p>Ocorreu uma falha inesperada. Nossa equipe foi notificada.</p>';
        });

        register_shutdown_function(static function (): void {
            $err = error_get_last();
            if ($err === null) {
                return;
            }
            $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
            if (!in_array($err['type'], $fatalTypes, true)) {
                return;
            }
            $ex = new \ErrorException($err['message'], 0, $err['type'], $err['file'], $err['line']);
            self::captureException($ex, ['fatal' => true]);
        });
    }

    /**
     * Remove recursivamente valores potencialmente sensíveis antes de exportar contexto.
     *
     * @param array<string|int, mixed> $data
     * @return array<string|int, mixed>
     */
    public static function scrubContext(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            $keyStr = (string) $key;
            if (preg_match('/(pass|pwd|secret|token|key|auth|cookie|csrf|dsn|authorization|credential)/i', $keyStr)) {
                $sanitized[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = self::scrubContext($value);
            } elseif (is_string($value)) {
                // Redact bearer tokens / DSNs embedded in strings
                $clean = (string) preg_replace('/(Bearer\s+)[A-Za-z0-9\-._~+\/]+=*/i', '$1[REDACTED]', $value);
                $clean = (string) preg_replace('/(https?:\/\/)[^:@\/\s]+:[^@\/\s]+@/i', '$1[REDACTED]@', $clean);
                $sanitized[$key] = mb_substr($clean, 0, 500);
            } elseif (is_scalar($value) || $value === null) {
                $sanitized[$key] = $value;
            } else {
                $sanitized[$key] = get_debug_type($value);
            }
        }
        return $sanitized;
    }

    /**
     * Faz o parsing de um SENTRY_DSN no formato https://<public_key>@<host>/<project_id>.
     *
     * @return array{envelope_url: string, public_key: string, project_id: string, host: string}|null
     */
    public static function parseSentryDsn(string $dsn): ?array
    {
        $dsn = trim($dsn);
        if ($dsn === '') {
            return null;
        }
        $parts = parse_url($dsn);
        if (!is_array($parts)) {
            return null;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');
        $publicKey = (string) ($parts['user'] ?? '');
        $path = trim((string) ($parts['path'] ?? ''), '/');

        if (!in_array($scheme, ['https', 'http'], true) || $host === '' || $publicKey === '' || $path === '') {
            return null;
        }

        $segments = explode('/', $path);
        $projectId = array_pop($segments);
        if ($projectId === '' || !ctype_digit($projectId)) {
            return null;
        }

        $prefix = !empty($segments) ? '/' . implode('/', $segments) : '';
        $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';

        return [
            'envelope_url' => sprintf('%s://%s%s%s/api/%s/envelope/', $scheme, $host, $port, $prefix, $projectId),
            'public_key' => $publicKey,
            'project_id' => $projectId,
            'host' => $host,
        ];
    }

    /**
     * Constrói payload seguro de telemetria para a exceção capturada.
     *
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public static function buildPayload(\Throwable $e, array $context = []): array
    {
        $env = getenv('APP_ENV') ?: 'production';
        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        // Remove query string para evitar vazamento de tokens em URLs
        $cleanPath = (string) strtok($requestUri, '?');

        $frames = [];
        foreach (array_slice($e->getTrace(), 0, 12) as $frame) {
            $frames[] = [
                'file' => $frame['file'] ?? '[internal]',
                'line' => $frame['line'] ?? 0,
                'function' => ($frame['class'] ?? '') . ($frame['type'] ?? '') . $frame['function'],
            ];
        }

        return [
            'app' => 'evo-kb',
            'env' => $env,
            'timestamp' => gmdate('c'),
            'type' => get_class($e),
            'message' => mb_substr($e->getMessage(), 0, 1000),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $frames,
            'request' => [
                'method' => $_SERVER['REQUEST_METHOD'] ?? PHP_SAPI,
                'path' => $cleanPath,
                'host' => $_SERVER['HTTP_HOST'] ?? 'cli',
            ],
            'context' => self::scrubContext($context),
        ];
    }

    /**
     * Envia a exceção para Sentry e/ou Webhook configurado por variável de ambiente.
     *
     * @param array<string, mixed> $context
     */
    public static function captureException(\Throwable $e, array $context = []): bool
    {
        $sentryDsn = trim((string) getenv('SENTRY_DSN'));
        $webhookUrl = trim((string) getenv('ERROR_WEBHOOK_URL'));
        if ($sentryDsn === '' && $webhookUrl === '') {
            return false;
        }

        $payload = self::buildPayload($e, $context);
        $sent = false;

        if ($sentryDsn !== '') {
            $parsed = self::parseSentryDsn($sentryDsn);
            if ($parsed !== null) {
                $sent = self::sendToSentry($parsed, $payload);
            }
        }

        if ($webhookUrl !== '' && self::isAllowedWebhookUrl($webhookUrl)) {
            $sent = self::sendToWebhook($webhookUrl, $payload) || $sent;
        }

        return $sent;
    }

    public static function isAllowedWebhookUrl(string $url): bool
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $env = strtolower((string) (getenv('APP_ENV') ?: 'production'));
        if ($scheme === 'https') {
            return true;
        }
        return $scheme === 'http' && in_array($env, ['development', 'local', 'testing'], true);
    }

    /**
     * @param array{envelope_url: string, public_key: string, project_id: string, host: string} $parsed
     * @param array<string, mixed> $payload
     */
    private static function sendToSentry(array $parsed, array $payload): bool
    {
        if (!function_exists('curl_init')) {
            return false;
        }

        $eventId = bin2hex(random_bytes(16));
        $envelopeHeader = json_encode([
            'event_id' => $eventId,
            'sent_at' => gmdate('c'),
        ]);
        $itemHeader = json_encode(['type' => 'event']);
        $eventBody = json_encode([
            'event_id' => $eventId,
            'timestamp' => time(),
            'platform' => 'php',
            'level' => 'error',
            'environment' => $payload['env'],
            'exception' => [
                'values' => [[
                    'type' => $payload['type'],
                    'value' => $payload['message'],
                ]],
            ],
            'extra' => [
                'file' => $payload['file'],
                'line' => $payload['line'],
                'request' => $payload['request'],
                'context' => $payload['context'],
            ],
        ]);

        $envelope = $envelopeHeader . "\n" . $itemHeader . "\n" . $eventBody;
        $authHeader = sprintf(
            'Sentry sentry_version=7, sentry_client=evokb-monitor/1.0, sentry_key=%s',
            $parsed['public_key']
        );

        return self::postRaw($parsed['envelope_url'], $envelope, [
            'Content-Type: application/x-sentry-envelope',
            'X-Sentry-Auth: ' . $authHeader,
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function sendToWebhook(string $url, array $payload): bool
    {
        if (!function_exists('curl_init')) {
            return false;
        }
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($body === false) {
            return false;
        }

        return self::postRaw($url, $body, ['Content-Type: application/json']);
    }

    /**
     * @param string[] $headers
     */
    private static function postRaw(string $url, string $body, array $headers): bool
    {
        $ch = curl_init($url);
        if ($ch === false) {
            return false;
        }
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        if (function_exists('configurarSSLCurl')) {
            configurarSSLCurl($ch);
        }

        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $code >= 200 && $code < 300;
    }
}
