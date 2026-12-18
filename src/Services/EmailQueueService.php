<?php

namespace App\Services;

/**
 * Serviço de fila assíncrona de e-mails (P2-05).
 * Evita bloqueio de requisições HTTP por envio síncrono de SMTP/API.
 */
class EmailQueueService
{
    public static function enqueue(\PDO $db, string $recipient, string $subject, string $bodyHtml): bool
    {
        $recipient = trim($recipient);
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $stmt = $db->prepare("
            INSERT INTO email_queue (recipient, subject, body_html, status, scheduled_at)
            VALUES (:to, :subj, :body, 'pending', NOW())
        ");
        return $stmt->execute([
            ':to' => $recipient,
            ':subj' => mb_substr($subject, 0, 255),
            ':body' => $bodyHtml,
        ]);
    }

    /**
     * Tenta enfileirar em email_queue; se a tabela ainda não existir, faz fallback para envio direto.
     */
    public static function enqueueOrSend(\PDO $db, string $recipient, string $subject, string $bodyHtml): bool
    {
        try {
            return self::enqueue($db, $recipient, $subject, $bodyHtml);
        } catch (\Throwable $e) {
            error_log('EmailQueue fallback to direct send: ' . $e->getMessage());
            return function_exists('enviarEmail') ? (bool) \enviarEmail($recipient, $subject, $bodyHtml) : false;
        }
    }

    /**
     * Processa um lote de e-mails pendentes (invocado por scripts/process_email_queue.php).
     *
     * @return array{processed:int, sent:int, failed:int}
     */
    public static function processBatch(\PDO $db, int $limit = 25, int $maxAttempts = 3): array
    {
        $limit = max(1, min(200, $limit));
        $stmt = $db->prepare("
            SELECT id, recipient, subject, body_html, attempts
            FROM email_queue
            WHERE status = 'pending' AND scheduled_at <= NOW()
            ORDER BY id ASC
            LIMIT :lim
        ");
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $stats = ['processed' => 0, 'sent' => 0, 'failed' => 0];
        $stmtLock = $db->prepare("UPDATE email_queue SET status = 'processing' WHERE id = :id AND status = 'pending'");
        $stmtSent = $db->prepare("UPDATE email_queue SET status = 'sent', sent_at = NOW(), last_error = NULL WHERE id = :id");
        $stmtRetry = $db->prepare("
            UPDATE email_queue
            SET status = :st, attempts = :att, last_error = :err,
                scheduled_at = DATE_ADD(NOW(), INTERVAL :delay MINUTE)
            WHERE id = :id
        ");

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $stmtLock->execute([':id' => $id]);
            if ($stmtLock->rowCount() === 0) {
                continue; // Já reservado por outro worker
            }

            $stats['processed']++;
            $attempts = ((int) $row['attempts']) + 1;
            $ok = false;
            $errMsg = '';

            try {
                $ok = function_exists('enviarEmail')
                    && (bool) \enviarEmail((string) $row['recipient'], (string) $row['subject'], (string) $row['body_html']);
                if (!$ok) {
                    $errMsg = 'Falha no provedor de envio de e-mail.';
                }
            } catch (\Throwable $e) {
                $ok = false;
                $errMsg = mb_substr($e->getMessage(), 0, 480);
            }

            if ($ok) {
                $stmtSent->execute([':id' => $id]);
                $stats['sent']++;
            } else {
                $nextStatus = $attempts >= $maxAttempts ? 'failed' : 'pending';
                $delayMin = $attempts * 5;
                $stmtRetry->execute([
                    ':st' => $nextStatus,
                    ':att' => $attempts,
                    ':err' => $errMsg,
                    ':delay' => $delayMin,
                    ':id' => $id,
                ]);
                $stats['failed']++;
            }
        }

        return $stats;
    }
}
