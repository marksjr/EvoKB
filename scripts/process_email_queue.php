<?php
/**
 * Worker CLI para processamento assíncrono da fila de e-mails (P2-05).
 * Agendar via cron a cada 1-5 minutos:
 *   * * * * * php /caminho/scripts/process_email_queue.php --limit=30
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../includes/functions.php';

$opts = getopt('', ['limit::', 'max-attempts::']);
$limit = isset($opts['limit']) ? (int) $opts['limit'] : 25;
$maxAttempts = isset($opts['max-attempts']) ? (int) $opts['max-attempts'] : 3;

$stats = \App\Services\EmailQueueService::processBatch($pdo, $limit, $maxAttempts);
echo sprintf(
    "[%s] email_queue: processed=%d sent=%d failed=%d\n",
    date('Y-m-d H:i:s'),
    $stats['processed'],
    $stats['sent'],
    $stats['failed']
);
