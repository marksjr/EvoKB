<?php
// Carrega .env (se existir) sem sobrescrever variáveis reais do ambiente (Easypanel/Docker/SO)
require_once __DIR__ . '/env.php';

// Root Path
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR);
}

// Carrega as configurações locais geradas pelo instalador, se existir
if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

// URL Base dinâmica
if (!defined('BASE_URL')) {
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    // Remove subdiretório + arquivo .php (ex: /admin/settings.php, /auth/login.php, /public/index.php)
    $baseDir = preg_replace('#/(admin|auth|api|public|install)/[^/]+\.php$#', '', $scriptName);
    // Remove arquivo .php na raiz (ex: /index.php, /quick_links.php)
    $baseDir = preg_replace('#/[^/]+\.php$#', '', (string) $baseDir);
    $baseDir = rtrim((string) $baseDir, '/') . '/';
    define('BASE_URL', $baseDir);
}

// Configurações do Banco de Dados (P2-06: fail-fast em produção se credenciais ausentes)
// Exceção controlada: instalação inicial pendente (sem install.lock e com pasta install/),
// permitindo redirecionamento automático em config/db.php para /install/.
$_dbEnv = strtolower((string) (getenv('APP_ENV') ?: 'production'));
$_isProduction = ($_dbEnv === 'production');
$_isInstallPending = !file_exists(ROOT_PATH . 'install.lock') && is_dir(ROOT_PATH . 'install');

if ($_isProduction && !defined('DB_USER') && !$_isInstallPending) {
    $envDbUser = getenv('DB_USER');
    $envDbPass = getenv('DB_PASS');
    if ($envDbUser === false || trim((string) $envDbUser) === '' || $envDbPass === false || (string) $envDbPass === '') {
        error_log('CRITICAL: Variáveis de ambiente DB_USER e DB_PASS (ou config/config.local.php) são obrigatórias em produção.');
        if (PHP_SAPI !== 'cli') {
            http_response_code(503);
            header('Content-Type: text/plain; charset=utf-8');
        }
        exit('Service Unavailable: database credentials not configured for production.');
    }
}

if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
}
if (!defined('DB_USER')) {
    define('DB_USER', getenv('DB_USER') ?: ($_isProduction ? '' : 'root'));
}
if (!defined('DB_PASS')) {
    define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('DB_NAME') ?: 'base_conhecimento');
}
