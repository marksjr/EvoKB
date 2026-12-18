<?php
// Healthcheck simples (não expõe segredos nem stack traces)
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$checks = ['db' => 'error', 'php' => 'ok'];
$ok = false;

try {
    require_once __DIR__ . '/includes/functions.php';
    $pdo->query('SELECT 1');
    $checks['db'] = 'ok';
    $checks['version'] = getConfig('app_version', '1.0.0');
    $freeBytes = @disk_free_space(__DIR__);
    if ($freeBytes !== false) {
        $checks['disk_free_mb'] = (int) round($freeBytes / 1048576);
    }
    $ok = true;
} catch (Throwable $e) {
    error_log('Healthcheck error: ' . $e->getMessage());
}

http_response_code($ok ? 200 : 503);
echo json_encode(['status' => $ok ? 'ok' : 'degraded', 'checks' => $checks], JSON_UNESCAPED_UNICODE);
