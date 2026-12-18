-- Migration 003: Fila assíncrona de e-mails, proteção server-side de formulários e cotas de upload (P2-05)

CREATE TABLE IF NOT EXISTS `email_queue` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `recipient` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body_html` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','processing','sent','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `attempts` tinyint unsigned NOT NULL DEFAULT '0',
  `last_error` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scheduled_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sent_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email_queue_status_sched` (`status`, `scheduled_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `form_uploads_log` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `form_id` int NOT NULL,
  `ip_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bytes_size` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_form_uploads_day` (`form_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @col_ip := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'form_submissions'
      AND COLUMN_NAME = 'ip_hash'
);
SET @sql_ip := IF(
    @col_ip = 0,
    'ALTER TABLE `form_submissions` ADD COLUMN `ip_hash` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `user_id`, ADD COLUMN `session_hash` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `ip_hash`, ADD INDEX `idx_form_sub_ip_created` (`form_id`, `ip_hash`, `created_at`)',
    'SELECT 1'
);
PREPARE stmt_ip FROM @sql_ip;
EXECUTE stmt_ip;
DEALLOCATE PREPARE stmt_ip;
