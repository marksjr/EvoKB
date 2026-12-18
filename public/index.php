<?php

// Carregar .env (se existir) sem sobrescrever variáveis reais do ambiente (Easypanel/Docker/SO)
require_once __DIR__ . '/../config/env.php';

// Configuração de erros para produção
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);
ini_set('log_errors', '1');
$customLogFile = trim((string) getenv('APP_LOG_FILE'));
if ($customLogFile !== '') {
    ini_set('error_log', $customLogFile);
} else {
    $defaultLogDir = __DIR__ . '/../logs';
    if (!is_dir($defaultLogDir)) {
        @mkdir($defaultLogDir, 0755, true);
    }
    ini_set('error_log', $defaultLogDir . '/php_errors.log');
}

// Security Headers + Per-Request CSP Nonce
$cspNonce = base64_encode(random_bytes(16));
$GLOBALS['csp_nonce'] = $cspNonce;

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
if (evokb_is_https_request()) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// CSP enforced (assets 100% locais em assets/css e assets/vendor — P1-05 / P2-06)
// Defina CSP_STRICT_NONCE=true para ativar script-src baseado em nonce estrito.
$strictNonce = strtolower((string) getenv('CSP_STRICT_NONCE')) === 'true';
$scriptSrc = $strictNonce
    ? "'self' 'nonce-{$cspNonce}'"
    : "'self' 'unsafe-inline'";
header(
    "Content-Security-Policy: default-src 'self'; "
    . "script-src {$scriptSrc}; "
    . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
    . "font-src 'self' data: https://fonts.gstatic.com; "
    . "img-src 'self' data: https:; "
    . "connect-src 'self'; "
    . "frame-ancestors 'self'; "
    . "base-uri 'self'; "
    . "form-action 'self'"
);

require_once __DIR__ . '/../autoload.php';

// Registrar monitoramento de exceções e erros fatais (P2-04)
\App\Services\ErrorMonitorService::register();

// Carregar Configurações Globais
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

use Core\Router;

$router = new Router();

// Carregar definições de rotas
require_once __DIR__ . '/../routes/web.php';
require_once __DIR__ . '/../routes/api.php';

// Iniciar o roteamento
$router->dispatch();
