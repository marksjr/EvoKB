<?php

/**
 * Carregador leve de arquivo .env + helper de detecção HTTPS atrás de proxy reverso
 * (compatível com Easypanel/Traefik/Docker, cPanel e WAMP sem conflitos).
 *
 * Regra de precedência:
 *   1. Variáveis reais do ambiente (Easypanel / Docker / Apache SetEnv / systemd) SEMPRE vencem.
 *   2. Variáveis do arquivo .env na raiz (usadas somente se não definidas no ambiente).
 */

if (!function_exists('evokb_load_env')) {
    function evokb_load_env(?string $envPath = null, bool $forceReload = false): void
    {
        static $loadedPaths = [];

        $path = $envPath ?? (dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');
        if (!$forceReload && isset($loadedPaths[$path])) {
            return;
        }
        $loadedPaths[$path] = true;

        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            if (str_starts_with($trimmed, 'export ')) {
                $trimmed = trim(substr($trimmed, 7));
            }
            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }

            $key = trim(substr($trimmed, 0, $eqPos));
            if ($key === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
                continue;
            }

            // Nunca sobrescrever variáveis já injetadas pelo Easypanel/Docker/SO
            if (getenv($key) !== false || array_key_exists($key, $_ENV)) {
                continue;
            }

            $rawValue = trim(substr($trimmed, $eqPos + 1));
            $len = strlen($rawValue);
            if ($len >= 2 && $rawValue[0] === '"' && $rawValue[$len - 1] === '"') {
                $value = str_replace(['\\n', '\\r', '\\"', '\\\\'], ["\n", "\r", '"', '\\'], substr($rawValue, 1, -1));
            } elseif ($len >= 2 && $rawValue[0] === "'" && $rawValue[$len - 1] === "'") {
                $value = substr($rawValue, 1, -1);
            } else {
                // Remover comentário inline não escapado (ex.: APP_ENV=development # local)
                $hashPos = strpos($rawValue, ' #');
                if ($hashPos !== false) {
                    $rawValue = trim(substr($rawValue, 0, $hashPos));
                }
                $value = $rawValue;
            }

            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

if (!function_exists('evokb_is_trusted_proxy')) {
    function evokb_is_trusted_proxy(string $remoteAddr): bool
    {
        if ($remoteAddr === '') {
            return false;
        }
        if (in_array($remoteAddr, ['127.0.0.1', '::1'], true)) {
            return true;
        }

        $trustedList = trim((string) getenv('TRUSTED_PROXIES'));
        if ($trustedList !== '') {
            $ips = array_map('trim', explode(',', $trustedList));
            if (in_array($remoteAddr, $ips, true)) {
                return true;
            }
        }

        // Em Docker / Easypanel (Traefik), a requisição chega via rede privada RFC1918
        if (strtolower((string) getenv('TRUST_PROXY_PRIVATE_NET')) === 'true') {
            if (filter_var($remoteAddr, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                // IPv4 não público (10.0.0.0/8, 172.16.0.0/12, 192.168.0.0/16)
                $isPublic = filter_var($remoteAddr, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
                return $isPublic === false;
            }
        }

        return false;
    }
}

if (!function_exists('evokb_is_https_request')) {
    function evokb_is_https_request(): bool
    {
        if (strtolower((string) getenv('APP_HTTPS')) === 'true') {
            return true;
        }
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        $forwardedProto = strtolower(trim((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
        if ($forwardedProto !== '') {
            // Pode vir lista separada por vírgula ("https,http")
            $firstProto = trim(explode(',', $forwardedProto)[0]);
            if ($firstProto === 'https' && evokb_is_trusted_proxy((string) ($_SERVER['REMOTE_ADDR'] ?? ''))) {
                return true;
            }
        }
        return false;
    }
}

evokb_load_env();
