-- Migration 001: Índices FULLTEXT para busca ranqueada em artigos e páginas (P2-01)
-- Idempotente para MySQL 8+ / MariaDB 10.5+

SET @idx_art := (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'artigos'
      AND INDEX_NAME = 'ft_artigos_busca'
);
SET @sql_art := IF(
    @idx_art = 0,
    'ALTER TABLE `artigos` ADD FULLTEXT INDEX `ft_artigos_busca` (`titulo`, `resumo`, `conteudo`)',
    'SELECT 1'
);
PREPARE stmt_art FROM @sql_art;
EXECUTE stmt_art;
DEALLOCATE PREPARE stmt_art;

SET @idx_pag := (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'paginas'
      AND INDEX_NAME = 'ft_paginas_busca'
);
SET @sql_pag := IF(
    @idx_pag = 0,
    'ALTER TABLE `paginas` ADD FULLTEXT INDEX `ft_paginas_busca` (`titulo`, `conteudo`)',
    'SELECT 1'
);
PREPARE stmt_pag FROM @sql_pag;
EXECUTE stmt_pag;
DEALLOCATE PREPARE stmt_pag;
