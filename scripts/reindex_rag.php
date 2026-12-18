<?php
/**
 * Script CLI para reindexar chunks (e embeddings opcionais) de todos os artigos publicados (P2-02).
 *
 * Uso:
 *   php scripts/reindex_rag.php [--embeddings]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../includes/functions.php';

$withEmbeddings = in_array('--embeddings', $argv, true);
$rag = new \App\Services\RAGService();

$batchSize = 50;
$offset = 0;
$totalArticles = 0;
$totalChunks = 0;

while (true) {
    $stmt = $pdo->prepare("
        SELECT id, titulo, conteudo
        FROM artigos
        WHERE ativa = 1 AND (status = 'publicado' OR status IS NULL)
        ORDER BY id ASC
        LIMIT :lim OFFSET :off
    ");
    $stmt->bindValue(':lim', $batchSize, PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($rows)) {
        break;
    }

    foreach ($rows as $row) {
        $count = $rag->indexArticle($pdo, (int) $row['id'], (string) $row['titulo'], (string) $row['conteudo'], $withEmbeddings);
        $totalArticles++;
        $totalChunks += $count;
    }
    $offset += $batchSize;
}

\App\Controllers\ApiController::invalidateAiCache();
echo "RAG reindexação concluída: {$totalArticles} artigos, {$totalChunks} chunks (embeddings=" . ($withEmbeddings ? 'on' : 'off') . ").\n";
