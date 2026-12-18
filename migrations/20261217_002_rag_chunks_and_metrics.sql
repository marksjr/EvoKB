-- Migration 002: Tabelas para RAG híbrido (chunking + embeddings) e métricas de IA (P2-02)

CREATE TABLE IF NOT EXISTS `artigo_chunks` (
  `id` int NOT NULL AUTO_INCREMENT,
  `artigo_id` int NOT NULL,
  `chunk_index` int NOT NULL DEFAULT 0,
  `heading` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `heading_anchor` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `chunk_text` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `content_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_estimate` int NOT NULL DEFAULT 0,
  `embedding_json` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `embedding_model` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_chunks_artigo` (`artigo_id`),
  KEY `idx_chunks_hash` (`content_hash`),
  FULLTEXT KEY `ft_chunk_text` (`heading`, `chunk_text`),
  CONSTRAINT `artigo_chunks_ibfk_1` FOREIGN KEY (`artigo_id`) REFERENCES `artigos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_query_metrics` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `query_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `provider` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `cached` tinyint(1) NOT NULL DEFAULT 0,
  `fallback_used` tinyint(1) NOT NULL DEFAULT 0,
  `latency_ms` int NOT NULL DEFAULT 0,
  `prompt_tokens_est` int NOT NULL DEFAULT 0,
  `response_tokens_est` int NOT NULL DEFAULT 0,
  `cost_usd_est` decimal(10,6) NOT NULL DEFAULT 0.000000,
  `sources_count` int NOT NULL DEFAULT 0,
  `feedback` enum('useful','not_useful') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ai_metrics_created` (`created_at`),
  KEY `idx_ai_metrics_query` (`query_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
