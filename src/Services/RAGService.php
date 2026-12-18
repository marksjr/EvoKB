<?php

namespace App\Services;

/**
 * Serviço de RAG híbrido (P2-02):
 * - Chunking por seções/headings (500–800 tokens com overlap)
 * - Busca híbrida: FULLTEXT/BM25 local + embeddings via API do provedor configurado (Gemini/OpenAI)
 * - Fallback automático local quando embeddings/IA não estão disponíveis
 * - Citações verificáveis por trecho com âncora (#heading ou #:~:text=)
 * - Telemetria de latência, custo estimado e feedback do usuário
 */
class RAGService
{
    /**
     * Divide conteúdo HTML em chunks com preservação de heading e overlap de palavras.
     *
     * @return array<int, array{chunk_index:int, heading:string, heading_anchor:string, chunk_text:string, content_hash:string, token_estimate:int}>
     */
    public static function chunkHtml(string $html, int $targetWords = 450, int $overlapWords = 70): array
    {
        $targetWords = max(100, $targetWords);
        $overlapWords = max(0, min((int) ($targetWords / 2), $overlapWords));

        // Quebrar por seções de headings h2/h3/h4 preservando títulos
        $pattern = '/(<h[2-4][^>]*>.*?<\/h[2-4]>)/is';
        $parts = preg_split($pattern, $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [$html];

        $sections = [];
        $currentHeading = '';
        $currentAnchor = '';
        $buffer = '';

        foreach ($parts as $part) {
            if (preg_match('/^<h[2-4][^>]*>(.*?)<\/h[2-4]>$/is', $part, $m)) {
                if (trim($buffer) !== '') {
                    $sections[] = ['heading' => $currentHeading, 'anchor' => $currentAnchor, 'text' => $buffer];
                    $buffer = '';
                }
                $currentHeading = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $currentAnchor = self::slugifyAnchor($currentHeading);
            } else {
                $buffer .= "\n" . $part;
            }
        }
        if (trim($buffer) !== '' || $currentHeading !== '') {
            $sections[] = ['heading' => $currentHeading, 'anchor' => $currentAnchor, 'text' => $buffer];
        }

        $chunks = [];
        $chunkIdx = 0;

        foreach ($sections as $sec) {
            $plain = html_entity_decode(
                strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</li>', '</tr>'], "\n", $sec['text'])),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            );
            $plain = trim(preg_replace('/[ \t]+/', ' ', preg_replace('/\n{3,}/', "\n\n", $plain) ?? $plain) ?? $plain);
            if ($plain === '') {
                continue;
            }

            $words = preg_split('/\s+/u', $plain) ?: [];
            $totalWords = count($words);
            $step = max(1, $targetWords - $overlapWords);

            for ($offset = 0; $offset < $totalWords; $offset += $step) {
                $slice = array_slice($words, $offset, $targetWords);
                $chunkText = trim(implode(' ', $slice));
                if ($chunkText === '') {
                    continue;
                }
                $chunks[] = [
                    'chunk_index' => $chunkIdx++,
                    'heading' => mb_substr($sec['heading'], 0, 250),
                    'heading_anchor' => mb_substr($sec['anchor'], 0, 250),
                    'chunk_text' => $chunkText,
                    'content_hash' => hash('sha256', $sec['heading'] . '|' . $chunkText),
                    'token_estimate' => (int) ceil(count($slice) * 1.33),
                ];
                if ($offset + $targetWords >= $totalWords) {
                    break;
                }
            }
        }

        return $chunks;
    }

    /**
     * Similaridade de cosseno entre dois vetores de embedding.
     *
     * @param array<int, float|int> $vecA
     * @param array<int, float|int> $vecB
     */
    public static function cosineSimilarity(array $vecA, array $vecB): float
    {
        $len = min(count($vecA), count($vecB));
        if ($len === 0) {
            return 0.0;
        }
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        for ($i = 0; $i < $len; $i++) {
            $a = (float) $vecA[$i];
            $b = (float) $vecB[$i];
            $dot += $a * $b;
            $normA += $a * $a;
            $normB += $b * $b;
        }
        if ($normA <= 0.0 || $normB <= 0.0) {
            return 0.0;
        }
        return max(0.0, min(1.0, $dot / (sqrt($normA) * sqrt($normB))));
    }

    /**
     * Pontuação lexical local (BM25 simplificado) normalizada entre 0 e 1.
     */
    public static function lexicalScore(string $query, string $text, string $heading = ''): float
    {
        $tokens = SearchService::extractTokens(mb_strtolower($query));
        if (empty($tokens)) {
            return 0.0;
        }
        $haystack = mb_strtolower($text);
        $headLower = mb_strtolower($heading);
        $docLen = max(1, str_word_count($haystack));
        $avgLen = 350.0;
        $k1 = 1.5;
        $b = 0.75;

        $score = 0.0;
        foreach ($tokens as $token) {
            if (mb_strlen($token) < 2) {
                continue;
            }
            $tf = substr_count($haystack, $token);
            if ($tf > 0) {
                $score += ($tf * ($k1 + 1)) / ($tf + $k1 * (1 - $b + $b * ($docLen / $avgLen)));
            }
            if ($headLower !== '' && str_contains($headLower, $token)) {
                $score += 1.5;
            }
        }

        // Normalização suave para [0, 1]
        $maxPossible = max(1.0, count($tokens) * 3.0);
        return min(1.0, $score / $maxPossible);
    }

    /**
     * Gera embedding via provedor configurado (Gemini ou OpenAI).
     * Retorna null se provedor não suportar embeddings ou sem chave/falha (fallback local automático).
     *
     * @return array{vector: array<int, float>, model: string}|null
     */
    public static function generateEmbedding(string $text, ?string $provider = null): ?array
    {
        if (!function_exists('getConfig') || !function_exists('curl_init')) {
            return null;
        }
        $provider = $provider ?: (string) getConfig('ai_provider', 'gemini');
        $text = trim(mb_substr($text, 0, 6000));
        if ($text === '') {
            return null;
        }

        $breaker = new AICircuitBreaker();
        $embedProviderKey = $provider . '_embed';
        if ($breaker->isOpen($embedProviderKey)) {
            return null;
        }

        $url = '';
        $headers = ['Content-Type: application/json'];
        $payload = [];
        $model = '';

        if ($provider === 'gemini') {
            $apiKey = (string) AIService::getKey('gemini');
            if ($apiKey === '') return null;
            $model = 'text-embedding-004';
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':embedContent';
            $headers[] = 'x-goog-api-key: ' . $apiKey;
            $payload = [
                'model' => 'models/' . $model,
                'content' => ['parts' => [['text' => $text]]],
            ];
        } elseif ($provider === 'openai') {
            $apiKey = (string) AIService::getKey('openai');
            if ($apiKey === '') return null;
            $model = 'text-embedding-3-small';
            $url = 'https://api.openai.com/v1/embeddings';
            $headers[] = 'Authorization: Bearer ' . $apiKey;
            $payload = [
                'model' => $model,
                'input' => $text,
            ];
        } else {
            return null;
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        if (function_exists('configurarSSLCurl')) {
            \configurarSSLCurl($ch);
        }

        $resp = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp === false || $httpCode !== 200) {
            $breaker->recordFailure($embedProviderKey, $httpCode);
            return null;
        }

        $breaker->recordSuccess($embedProviderKey);
        $decoded = json_decode((string) $resp, true);
        if (!is_array($decoded)) {
            return null;
        }

        $vector = null;
        if ($provider === 'gemini' && isset($decoded['embedding']['values']) && is_array($decoded['embedding']['values'])) {
            $vector = array_map('floatval', $decoded['embedding']['values']);
        } elseif ($provider === 'openai' && isset($decoded['data'][0]['embedding']) && is_array($decoded['data'][0]['embedding'])) {
            $vector = array_map('floatval', $decoded['data'][0]['embedding']);
        }

        return is_array($vector) && !empty($vector) ? ['vector' => $vector, 'model' => $model] : null;
    }

    /**
     * Reindexa os chunks de um artigo na tabela artigo_chunks (silencioso se tabela não existir ainda).
     */
    public function indexArticle(\PDO $db, int $articleId, string $title, string $html, bool $withEmbeddings = false): int
    {
        $chunks = self::chunkHtml($html);
        try {
            $db->beginTransaction();
            $db->prepare("DELETE FROM artigo_chunks WHERE artigo_id = :aid")->execute([':aid' => $articleId]);

            $stmt = $db->prepare("
                INSERT INTO artigo_chunks
                    (artigo_id, chunk_index, heading, heading_anchor, chunk_text, content_hash, token_estimate, embedding_json, embedding_model)
                VALUES
                    (:aid, :idx, :heading, :anchor, :txt, :hash, :tok, :emb, :emodel)
            ");

            foreach ($chunks as $chunk) {
                $embJson = null;
                $embModel = null;
                if ($withEmbeddings) {
                    $emb = self::generateEmbedding($title . "\n" . $chunk['heading'] . "\n" . $chunk['chunk_text']);
                    if ($emb !== null) {
                        $embJson = json_encode($emb['vector']);
                        $embModel = $emb['model'];
                    }
                }
                $stmt->execute([
                    ':aid' => $articleId,
                    ':idx' => $chunk['chunk_index'],
                    ':heading' => $chunk['heading'],
                    ':anchor' => $chunk['heading_anchor'],
                    ':txt' => $chunk['chunk_text'],
                    ':hash' => $chunk['content_hash'],
                    ':tok' => $chunk['token_estimate'],
                    ':emb' => $embJson,
                    ':emodel' => $embModel,
                ]);
            }
            $db->commit();
            return count($chunks);
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            // Tabela artigo_chunks pode ainda não estar migrada — não quebra o save do artigo
            error_log('RAG indexArticle skipped: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Recupera os top-K trechos mais relevantes de artigos publicados (busca híbrida BM25 + embeddings).
     *
     * @return array<int, array<string, mixed>>
     */
    public function retrieveTopChunks(\PDO $db, string $query, int $topK = 5, bool $tryEmbeddings = true): array
    {
        $candidates = $this->fetchChunkCandidatesFromTable($db, $query, 24);
        if (empty($candidates)) {
            $candidates = $this->fetchChunksOnTheFly($db, $query, 6);
        }
        if (empty($candidates)) {
            return [];
        }

        // Gerar embedding da pergunta somente se algum candidato possuir embedding salvo
        $hasStoredEmbeddings = false;
        foreach ($candidates as $c) {
            if (!empty($c['embedding_json'])) {
                $hasStoredEmbeddings = true;
                break;
            }
        }
        $queryVec = ($tryEmbeddings && $hasStoredEmbeddings)
            ? (self::generateEmbedding($query)['vector'] ?? null)
            : null;

        $scored = [];
        foreach ($candidates as $cand) {
            $lex = self::lexicalScore($query, (string) $cand['chunk_text'], (string) ($cand['heading'] ?? '') . ' ' . (string) ($cand['titulo'] ?? ''));
            $ftBoost = min(1.0, ((float) ($cand['ft_score'] ?? 0)) / 10.0);
            $lexicalCombined = max($lex, ($lex * 0.7) + ($ftBoost * 0.3));

            $finalScore = $lexicalCombined;
            if ($queryVec !== null && !empty($cand['embedding_json'])) {
                $chunkVec = json_decode((string) $cand['embedding_json'], true);
                if (is_array($chunkVec)) {
                    $cos = self::cosineSimilarity($queryVec, $chunkVec);
                    $finalScore = (0.6 * $cos) + (0.4 * $lexicalCombined);
                }
            }

            $cand['score'] = round($finalScore, 4);
            $cand['excerpt'] = mb_strimwidth((string) $cand['chunk_text'], 0, 220, '...');
            $cand['url'] = self::buildCitationUrl(
                (string) ($cand['slug'] ?: $cand['artigo_id']),
                (string) ($cand['heading_anchor'] ?? ''),
                (string) $cand['chunk_text']
            );
            $scored[] = $cand;
        }

        usort($scored, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
        return array_slice($scored, 0, max(1, $topK));
    }

    /**
     * Constrói URL verificável com âncora de heading ou Text Fragment (#:~:text=).
     */
    public static function buildCitationUrl(string $slugOrId, string $headingAnchor, string $chunkText): string
    {
        $base = defined('BASE_URL') ? BASE_URL : '/';
        $url = $base . 'article/' . $slugOrId;
        if ($headingAnchor !== '') {
            return $url . '#' . rawurlencode($headingAnchor);
        }
        $words = array_slice(preg_split('/\s+/u', trim($chunkText)) ?: [], 0, 7);
        $fragment = trim(implode(' ', $words));
        return $fragment !== '' ? ($url . '#:~:text=' . rawurlencode($fragment)) : $url;
    }

    public static function estimateCostUsd(string $provider, int $promptTokens, int $responseTokens): float
    {
        // Estimativa aproximada USD por 1M tokens (referência conservadora para observabilidade)
        $rates = [
            'gemini' => ['in' => 0.10, 'out' => 0.40],
            'openai' => ['in' => 0.15, 'out' => 0.60],
            'anthropic' => ['in' => 0.80, 'out' => 4.00],
            'groq' => ['in' => 0.05, 'out' => 0.10],
            'deepseek' => ['in' => 0.14, 'out' => 0.28],
            'openrouter' => ['in' => 0.20, 'out' => 0.60],
            'grok' => ['in' => 0.30, 'out' => 0.50],
            'ollama' => ['in' => 0.00, 'out' => 0.00],
        ];
        $r = $rates[$provider] ?? ['in' => 0.20, 'out' => 0.60];
        return round((($promptTokens / 1000000) * $r['in']) + (($responseTokens / 1000000) * $r['out']), 6);
    }

    /**
     * @param array<string, mixed> $metric
     */
    public function recordMetric(\PDO $db, array $metric): ?int
    {
        try {
            $stmt = $db->prepare("
                INSERT INTO ai_query_metrics
                    (query_hash, provider, model, cached, fallback_used, latency_ms, prompt_tokens_est, response_tokens_est, cost_usd_est, sources_count)
                VALUES
                    (:qh, :prov, :mod, :cached, :fb, :lat, :ptok, :rtok, :cost, :sc)
            ");
            $stmt->execute([
                ':qh' => (string) ($metric['query_hash'] ?? ''),
                ':prov' => mb_substr((string) ($metric['provider'] ?? 'local'), 0, 50),
                ':mod' => mb_substr((string) ($metric['model'] ?? ''), 0, 100),
                ':cached' => !empty($metric['cached']) ? 1 : 0,
                ':fb' => !empty($metric['fallback_used']) ? 1 : 0,
                ':lat' => max(0, (int) ($metric['latency_ms'] ?? 0)),
                ':ptok' => max(0, (int) ($metric['prompt_tokens_est'] ?? 0)),
                ':rtok' => max(0, (int) ($metric['response_tokens_est'] ?? 0)),
                ':cost' => (float) ($metric['cost_usd_est'] ?? 0.0),
                ':sc' => max(0, (int) ($metric['sources_count'] ?? 0)),
            ]);
            return (int) $db->lastInsertId();
        } catch (\Throwable $e) {
            // Tabela ai_query_metrics opcional antes da migration
            return null;
        }
    }

    public function recordFeedback(\PDO $db, int $metricId, string $feedback): bool
    {
        if ($metricId <= 0 || !in_array($feedback, ['useful', 'not_useful'], true)) {
            return false;
        }
        try {
            $stmt = $db->prepare("UPDATE ai_query_metrics SET feedback = :fb WHERE id = :id");
            return $stmt->execute([':fb' => $feedback, ':id' => $metricId]);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchChunkCandidatesFromTable(\PDO $db, string $query, int $limit): array
    {
        $statusFilter = "(a.status = 'publicado' OR (a.status IS NULL AND a.ativa = 1))";
        try {
            if (SearchService::shouldUseFulltext($query)) {
                $ft = SearchService::buildBooleanQuery($query);
                $stmt = $db->prepare("
                    SELECT c.artigo_id, c.chunk_index, c.heading, c.heading_anchor, c.chunk_text, c.content_hash,
                           c.embedding_json, a.titulo, a.slug,
                           MATCH(c.heading, c.chunk_text) AGAINST (:ft1 IN BOOLEAN MODE) AS ft_score
                    FROM artigo_chunks c
                    JOIN artigos a ON a.id = c.artigo_id
                    WHERE a.ativa = 1 AND {$statusFilter}
                      AND MATCH(c.heading, c.chunk_text) AGAINST (:ft2 IN BOOLEAN MODE)
                    ORDER BY ft_score DESC
                    LIMIT :lim
                ");
                $stmt->bindValue(':ft1', $ft);
                $stmt->bindValue(':ft2', $ft);
                $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
                $stmt->execute();
                $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
                if (!empty($rows)) {
                    return $rows;
                }
            }

            $tokens = SearchService::extractTokens($query);
            $likes = [];
            $params = [];
            foreach (array_slice($tokens, 0, 5) as $i => $tok) {
                if (mb_strlen($tok) >= 2) {
                    $likes[] = "(c.heading LIKE :t{$i} OR c.chunk_text LIKE :t{$i}b OR a.titulo LIKE :t{$i}c)";
                    $params[":t{$i}"] = "%{$tok}%";
                    $params[":t{$i}b"] = "%{$tok}%";
                    $params[":t{$i}c"] = "%{$tok}%";
                }
            }
            if (empty($likes)) {
                $likes[] = "(c.chunk_text LIKE :q OR a.titulo LIKE :q2)";
                $params[':q'] = "%{$query}%";
                $params[':q2'] = "%{$query}%";
            }
            $whereLike = implode(' OR ', $likes);
            $stmt = $db->prepare("
                SELECT c.artigo_id, c.chunk_index, c.heading, c.heading_anchor, c.chunk_text, c.content_hash,
                       c.embedding_json, a.titulo, a.slug, 0 AS ft_score
                FROM artigo_chunks c
                JOIN artigos a ON a.id = c.artigo_id
                WHERE a.ativa = 1 AND {$statusFilter} AND ({$whereLike})
                LIMIT :lim
            ");
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Fallback em memória caso artigo_chunks ainda esteja vazio/não migrado.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchChunksOnTheFly(\PDO $db, string $query, int $articleLimit): array
    {
        $searchService = new SearchService();
        $res = $searchService->searchUnified($db, $query, false, 0, '', 1, $articleLimit);
        $ids = [];
        foreach ($res['items'] as $item) {
            if (($item['tipo'] ?? 'artigo') === 'artigo') {
                $ids[] = (int) $item['id'];
            }
        }
        if (empty($ids)) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $db->prepare("SELECT id, titulo, slug, conteudo FROM artigos WHERE id IN ({$ph}) AND ativa = 1 AND (status = 'publicado' OR status IS NULL)");
        $stmt->execute($ids);
        $articles = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $out = [];
        foreach ($articles as $art) {
            $chunks = self::chunkHtml((string) ($art['conteudo'] ?? ''));
            foreach ($chunks as $ch) {
                $out[] = [
                    'artigo_id' => (int) $art['id'],
                    'chunk_index' => $ch['chunk_index'],
                    'heading' => $ch['heading'],
                    'heading_anchor' => $ch['heading_anchor'],
                    'chunk_text' => $ch['chunk_text'],
                    'content_hash' => $ch['content_hash'],
                    'embedding_json' => null,
                    'titulo' => (string) $art['titulo'],
                    'slug' => (string) ($art['slug'] ?? ''),
                    'ft_score' => 0,
                ];
            }
        }
        return $out;
    }

    private static function slugifyAnchor(string $text): string
    {
        $text = preg_replace('/[^\p{L}\p{N}\s-]+/u', '', mb_strtolower($text)) ?? '';
        $text = preg_replace('/[\s-]+/', '-', trim($text)) ?? '';
        return trim($text, '-');
    }
}
