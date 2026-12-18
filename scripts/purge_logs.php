<?php
/**
 * Rotina CLI de retenção/expurgo LGPD de logs e rotação de php_errors.log (P2-04).
 * Agendar diariamente via cron:
 *   0 3 * * * php /caminho/scripts/purge_logs.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../includes/functions.php';

$opts = getopt('', ['days::', 'max-log-mb::']);
$retentionDays = isset($opts['days'])
    ? max(7, (int) $opts['days'])
    : max(7, (int) getConfig('log_retention_days', 90));
$maxLogBytes = max(1, (int) ($opts['max-log-mb'] ?? 10)) * 1024 * 1024;

$tables = [
    ['table' => 'logs', 'col' => 'data_hora', 'extra' => ''],
    ['table' => 'buscas_log', 'col' => 'data_busca', 'extra' => ''],
    ['table' => 'api_integration_logs', 'col' => 'created_at', 'extra' => ''],
    ['table' => 'ai_query_metrics', 'col' => 'created_at', 'extra' => ''],
    ['table' => 'form_uploads_log', 'col' => 'created_at', 'extra' => ''],
    ['table' => 'email_queue', 'col' => 'created_at', 'extra' => " AND status IN ('sent', 'failed')"],
];

foreach ($tables as $cfg) {
    $deletedTotal = 0;
    try {
        do {
            $sql = sprintf(
                "DELETE FROM `%s` WHERE `%s` < DATE_SUB(NOW(), INTERVAL :days DAY)%s LIMIT 1000",
                $cfg['table'],
                $cfg['col'],
                $cfg['extra']
            );
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':days', $retentionDays, PDO::PARAM_INT);
            $stmt->execute();
            $affected = $stmt->rowCount();
            $deletedTotal += $affected;
        } while ($affected === 1000);
        echo "Purged {$cfg['table']}: {$deletedTotal} rows (> {$retentionDays}d)\n";
    } catch (Throwable $e) {
        echo "Skipped {$cfg['table']}: " . $e->getMessage() . "\n";
    }
}

// Rotação do arquivo de log de erros + alerta CRITICAL
$logCandidates = array_unique(array_filter([
    getenv('APP_LOG_FILE') ?: null,
    ROOT_PATH . 'logs' . DIRECTORY_SEPARATOR . 'php_errors.log',
]));

foreach ($logCandidates as $logFile) {
    if (!is_file($logFile)) {
        continue;
    }

    // Detectar entradas CRITICAL nas últimas linhas e alertar suporte
    $tail = @file_get_contents($logFile, false, null, max(0, filesize($logFile) - 65536));
    if (is_string($tail) && stripos($tail, 'CRITICAL:') !== false) {
        $supportEmail = trim((string) getConfig('support_email', ''));
        if ($supportEmail !== '' && filter_var($supportEmail, FILTER_VALIDATE_EMAIL)) {
            $siteName = getConfig('site_name', 'Evo KB');
            $html = emailTemplate(
                'Alerta CRITICAL detectado nos logs',
                '<p>Foram encontradas ocorrências <strong>CRITICAL</strong> em <code>' . htmlspecialchars(basename($logFile)) . '</code>. Verifique imediatamente o servidor.</p>'
            );
            \App\Services\EmailQueueService::enqueueOrSend($pdo, $supportEmail, "[{$siteName}] Alerta CRITICAL nos logs", $html);
        }
    }

    if (filesize($logFile) >= $maxLogBytes) {
        $archiveDir = dirname($logFile) . DIRECTORY_SEPARATOR . 'archive';
        if (!is_dir($archiveDir)) {
            @mkdir($archiveDir, 0750, true);
        }
        $rotated = $archiveDir . DIRECTORY_SEPARATOR . basename($logFile) . '.' . date('Ymd_His');
        if (@rename($logFile, $rotated)) {
            @touch($logFile);
            if (function_exists('gzopen')) {
                $in = @fopen($rotated, 'rb');
                $out = @gzopen($rotated . '.gz', 'wb9');
                if ($in && $out) {
                    while (!feof($in)) {
                        gzwrite($out, (string) fread($in, 65536));
                    }
                    fclose($in);
                    gzclose($out);
                    @unlink($rotated);
                }
            }
            // Manter apenas os 5 arquivos rotacionados mais recentes
            $archives = glob($archiveDir . DIRECTORY_SEPARATOR . basename($logFile) . '.*') ?: [];
            rsort($archives);
            foreach (array_slice($archives, 5) as $old) {
                @unlink($old);
            }
            echo "Rotated log file: {$logFile}\n";
        }
    }
}
