<?php

namespace App\Services;

/**
 * Serviço unificado de busca com FULLTEXT, ranking por relevância, paginação
 * e eliminação de N+1 para categorias na Home (P2-01).
 */
class SearchService
{
    /**
     * Decide se a query deve usar índice FULLTEXT (> 3 caracteres em pelo menos 1 termo).
     */
    public static function shouldUseFulltext(string $rawQuery): bool
    {
        $tokens = self::extractTokens($rawQuery);
        foreach ($tokens as $token) {
            if (mb_strlen($token) > 3) {
                return true;
            }
        }
        return false;
    }

    /**
     * Monta expressão segura para MySQL MATCH(...) AGAINST (? IN BOOLEAN MODE).
     */
    public static function buildBooleanQuery(string $rawQuery): string
    {
        $tokens = self::extractTokens($rawQuery);
        $terms = [];
        foreach ($tokens as $token) {
            if (mb_strlen($token) >= 2) {
                $terms[] = '+' . $token . '*';
            }
        }
        return implode(' ', $terms);
    }

    /**
     * @return array<int, string>
     */
    public static function extractTokens(string $rawQuery): array
    {
        $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', trim($rawQuery)) ?? '';
        $parts = preg_split('/\s+/u', trim($clean)) ?: [];
        return array_values(array_filter($parts, static fn(string $p): bool => $p !== ''));
    }

    /**
     * Busca unificada paginada (artigos + páginas) com ranking FULLTEXT e fallback LIKE.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, totalPages: int, usedFulltext: bool}
     */
    public function searchUnified(
        \PDO $db,
        string $query,
        bool $isEditor,
        int $catId = 0,
        string $tagFilter = '',
        int $page = 1,
        int $perPage = 20
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $includePages = ($catId <= 0 && $tagFilter === '' && $query !== '');

        $artStatus = $isEditor
            ? "(status IN ('publicado', 'privado') OR (status IS NULL AND ativa = 1))"
            : "(status = 'publicado' OR (status IS NULL AND ativa = 1))";
        $pagStatus = $artStatus;

        $useFulltext = $query !== '' && self::shouldUseFulltext($query);
        if ($useFulltext) {
            try {
                return $this->runFulltextUnified($db, $query, $artStatus, $pagStatus, $includePages, $catId, $tagFilter, $page, $perPage);
            } catch (\Throwable $e) {
                // Fallback seguro caso o índice FULLTEXT ainda não tenha sido migrado no banco
                error_log('FULLTEXT fallback to LIKE: ' . $e->getMessage());
            }
        }

        return $this->runLikeUnified($db, $query, $artStatus, $pagStatus, $includePages, $catId, $tagFilter, $page, $perPage);
    }

    /**
     * Busca rápida unificada para Live Search (/api/search): artigos + páginas com tipo e URL.
     *
     * @return array<int, array<string, mixed>>
     */
    public function searchLive(\PDO $db, string $query, bool $isEditor, int $limit = 8): array
    {
        $res = $this->searchUnified($db, $query, $isEditor, 0, '', 1, $limit);
        $base = defined('BASE_URL') ? BASE_URL : '/';
        return array_map(static function (array $row) use ($query, $base): array {
            $isPage = ($row['tipo'] ?? 'artigo') === 'pagina';
            $slug = $row['slug'] ?: $row['id'];
            $url = $isPage
                ? ($base . 'page/' . $slug)
                : ($base . 'article/' . $slug . '?q=' . urlencode($query));
            return [
                'id' => (int) $row['id'],
                'tipo' => $isPage ? 'pagina' : 'artigo',
                'titulo' => (string) $row['titulo'],
                'slug' => $isPage ? (string) $slug : ($slug . '?q=' . urlencode($query)),
                'url' => $url,
                'resumo' => mb_strimwidth(strip_tags((string) ($row['resumo'] ?? '')), 0, 90, '...'),
            ];
        }, $res['items']);
    }

    /**
     * Carrega categorias da Home + até N artigos publicados mais vistos por categoria SEM N+1 (1 query de artigos).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getHomeCategoriesWithArticles(\PDO $db, int $limitPerCategory = 5): array
    {
        $categories = $db->query("SELECT * FROM categorias ORDER BY nome ASC")->fetchAll(\PDO::FETCH_ASSOC);
        if (empty($categories)) {
            return [];
        }

        $byCat = [];
        try {
            // Window function (MySQL 8+ / MariaDB 10.2+) — 1 única query para todas as categorias
            $stmt = $db->prepare("
                SELECT id, titulo, slug, categoria_id
                FROM (
                    SELECT id, titulo, slug, categoria_id,
                           ROW_NUMBER() OVER (PARTITION BY categoria_id ORDER BY views DESC, id DESC) AS rn
                    FROM artigos
                    WHERE ativa = 1
                      AND (status = 'publicado' OR (status IS NULL AND ativa = 1))
                      AND categoria_id IS NOT NULL
                ) ranked
                WHERE rn <= :lim
                ORDER BY categoria_id ASC, rn ASC
            ");
            $stmt->bindValue(':lim', $limitPerCategory, \PDO::PARAM_INT);
            $stmt->execute();
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $art) {
                $byCat[(int) $art['categoria_id']][] = $art;
            }
        } catch (\Throwable $e) {
            // Fallback single-query com IN (...) para versões muito antigas de MySQL (ainda sem N+1)
            $ids = array_map(static fn(array $c): int => (int) $c['id'], $categories);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $db->prepare("
                SELECT id, titulo, slug, categoria_id
                FROM artigos
                WHERE categoria_id IN ($placeholders)
                  AND ativa = 1
                  AND (status = 'publicado' OR (status IS NULL AND ativa = 1))
                ORDER BY views DESC, id DESC
            ");
            $stmt->execute($ids);
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $art) {
                $cid = (int) $art['categoria_id'];
                if (count($byCat[$cid] ?? []) < $limitPerCategory) {
                    $byCat[$cid][] = $art;
                }
            }
        }

        foreach ($categories as &$cat) {
            $cat['artigos'] = $byCat[(int) $cat['id']] ?? [];
        }
        unset($cat);

        return $categories;
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, totalPages: int, usedFulltext: bool}
     */
    private function runFulltextUnified(
        \PDO $db,
        string $query,
        string $artStatus,
        string $pagStatus,
        bool $includePages,
        int $catId,
        string $tagFilter,
        int $page,
        int $perPage
    ): array {
        $ftExpr = self::buildBooleanQuery($query);
        $artWhere = ["ativa = 1", $artStatus, "MATCH(titulo, resumo, conteudo) AGAINST (:ft_art IN BOOLEAN MODE)"];
        $params = [':ft_art' => $ftExpr];

        if ($catId > 0) {
            $artWhere[] = "categoria_id = :cat";
            $params[':cat'] = $catId;
        }
        if ($tagFilter !== '') {
            $artWhere[] = "tags LIKE :tag";
            $params[':tag'] = '%' . $tagFilter . '%';
        }

        $artWhereSql = implode(' AND ', $artWhere);

        if ($includePages) {
            $countSql = "
                SELECT
                    (SELECT COUNT(*) FROM artigos WHERE {$artWhereSql}) +
                    (SELECT COUNT(*) FROM paginas WHERE ativa = 1 AND {$pagStatus} AND MATCH(titulo, conteudo) AGAINST (:ft_pag IN BOOLEAN MODE))
            ";
            $countParams = array_merge($params, [':ft_pag' => $ftExpr]);
            $stmtCount = $db->prepare($countSql);
            $stmtCount->execute($countParams);
            $total = (int) $stmtCount->fetchColumn();

            $totalPages = max(1, (int) ceil($total / $perPage));
            if ($page > $totalPages) {
                $page = $totalPages;
            }
            $offset = ($page - 1) * $perPage;

            $sql = "
                SELECT * FROM (
                    SELECT id, 'artigo' AS tipo, titulo, resumo, slug, views, data_criacao,
                           MATCH(titulo, resumo, conteudo) AGAINST (:ft_art_s IN BOOLEAN MODE) AS score
                    FROM artigos
                    WHERE {$artWhereSql}
                    UNION ALL
                    SELECT id, 'pagina' AS tipo, titulo, COALESCE(resumo, LEFT(conteudo, 240)) AS resumo, slug, 0 AS views, data_criacao,
                           MATCH(titulo, conteudo) AGAINST (:ft_pag_s IN BOOLEAN MODE) AS score
                    FROM paginas
                    WHERE ativa = 1 AND {$pagStatus}
                      AND MATCH(titulo, conteudo) AGAINST (:ft_pag_w IN BOOLEAN MODE)
                ) combined
                ORDER BY score DESC, data_criacao DESC
                LIMIT :limit OFFSET :offset
            ";
            $stmt = $db->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':ft_art_s', $ftExpr);
            $stmt->bindValue(':ft_pag_s', $ftExpr);
            $stmt->bindValue(':ft_pag_w', $ftExpr);
            $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } else {
            $stmtCount = $db->prepare("SELECT COUNT(*) FROM artigos WHERE {$artWhereSql}");
            $stmtCount->execute($params);
            $total = (int) $stmtCount->fetchColumn();

            $totalPages = max(1, (int) ceil($total / $perPage));
            if ($page > $totalPages) {
                $page = $totalPages;
            }
            $offset = ($page - 1) * $perPage;

            $sql = "
                SELECT id, 'artigo' AS tipo, titulo, resumo, slug, views, data_criacao,
                       MATCH(titulo, resumo, conteudo) AGAINST (:ft_art_s IN BOOLEAN MODE) AS score
                FROM artigos
                WHERE {$artWhereSql}
                ORDER BY score DESC, data_criacao DESC
                LIMIT :limit OFFSET :offset
            ";
            $stmt = $db->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':ft_art_s', $ftExpr);
            $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        }

        return [
            'items' => $this->attachUrls($items, $query),
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'usedFulltext' => true,
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, totalPages: int, usedFulltext: bool}
     */
    private function runLikeUnified(
        \PDO $db,
        string $query,
        string $artStatus,
        string $pagStatus,
        bool $includePages,
        int $catId,
        string $tagFilter,
        int $page,
        int $perPage
    ): array {
        $artWhere = ["ativa = 1", $artStatus];
        $artParams = [];
        $pagWhere = ["ativa = 1", $pagStatus];
        $pagParams = [];

        if ($query !== '') {
            $tokens = self::extractTokens($query);
            $artLikes = [];
            $pagLikes = [];
            foreach ($tokens as $i => $word) {
                if (mb_strlen($word) >= 2) {
                    $artLikes[] = "(titulo LIKE :aw_t{$i} OR resumo LIKE :aw_r{$i} OR conteudo LIKE :aw_c{$i} OR tags LIKE :aw_g{$i})";
                    $artParams[":aw_t{$i}"] = "%{$word}%";
                    $artParams[":aw_r{$i}"] = "%{$word}%";
                    $artParams[":aw_c{$i}"] = "%{$word}%";
                    $artParams[":aw_g{$i}"] = "%{$word}%";

                    $pagLikes[] = "(titulo LIKE :pw_t{$i} OR conteudo LIKE :pw_c{$i})";
                    $pagParams[":pw_t{$i}"] = "%{$word}%";
                    $pagParams[":pw_c{$i}"] = "%{$word}%";
                }
            }
            if (empty($artLikes)) {
                $artLikes[] = "(titulo LIKE :aq_t OR resumo LIKE :aq_r OR conteudo LIKE :aq_c OR tags LIKE :aq_g)";
                $artParams[':aq_t'] = "%{$query}%";
                $artParams[':aq_r'] = "%{$query}%";
                $artParams[':aq_c'] = "%{$query}%";
                $artParams[':aq_g'] = "%{$query}%";

                $pagLikes[] = "(titulo LIKE :pq_t OR conteudo LIKE :pq_c)";
                $pagParams[':pq_t'] = "%{$query}%";
                $pagParams[':pq_c'] = "%{$query}%";
            }
            $artWhere[] = '(' . implode(' AND ', $artLikes) . ')';
            $pagWhere[] = '(' . implode(' AND ', $pagLikes) . ')';
        }

        if ($catId > 0) {
            $artWhere[] = "categoria_id = :cat";
            $artParams[':cat'] = $catId;
        }
        if ($tagFilter !== '') {
            $artWhere[] = "tags LIKE :tag";
            $artParams[':tag'] = '%' . $tagFilter . '%';
        }

        $artWhereSql = implode(' AND ', $artWhere);
        $pagWhereSql = implode(' AND ', $pagWhere);

        if ($includePages) {
            $stmtCountA = $db->prepare("SELECT COUNT(*) FROM artigos WHERE {$artWhereSql}");
            $stmtCountA->execute($artParams);
            $countA = (int) $stmtCountA->fetchColumn();

            $stmtCountP = $db->prepare("SELECT COUNT(*) FROM paginas WHERE {$pagWhereSql}");
            $stmtCountP->execute($pagParams);
            $countP = (int) $stmtCountP->fetchColumn();

            $total = $countA + $countP;
            $totalPages = max(1, (int) ceil($total / $perPage));
            if ($page > $totalPages) {
                $page = $totalPages;
            }
            $offset = ($page - 1) * $perPage;

            $sql = "
                SELECT * FROM (
                    SELECT id, 'artigo' AS tipo, titulo, resumo, slug, views, data_criacao, 1 AS score
                    FROM artigos
                    WHERE {$artWhereSql}
                    UNION ALL
                    SELECT id, 'pagina' AS tipo, titulo, COALESCE(resumo, LEFT(conteudo, 240)) AS resumo, slug, 0 AS views, data_criacao, 0.8 AS score
                    FROM paginas
                    WHERE {$pagWhereSql}
                ) combined
                ORDER BY score DESC, data_criacao DESC
                LIMIT :limit OFFSET :offset
            ";
            $stmt = $db->prepare($sql);
            foreach (array_merge($artParams, $pagParams) as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } else {
            $stmtCount = $db->prepare("SELECT COUNT(*) FROM artigos WHERE {$artWhereSql}");
            $stmtCount->execute($artParams);
            $total = (int) $stmtCount->fetchColumn();

            $totalPages = max(1, (int) ceil($total / $perPage));
            if ($page > $totalPages) {
                $page = $totalPages;
            }
            $offset = ($page - 1) * $perPage;

            $sql = "
                SELECT id, 'artigo' AS tipo, titulo, resumo, slug, views, data_criacao, 1 AS score
                FROM artigos
                WHERE {$artWhereSql}
                ORDER BY data_criacao DESC
                LIMIT :limit OFFSET :offset
            ";
            $stmt = $db->prepare($sql);
            foreach ($artParams as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        }

        return [
            'items' => $this->attachUrls($items, $query),
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'usedFulltext' => false,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<int, array<string, mixed>>
     */
    private function attachUrls(array $items, string $query): array
    {
        $base = defined('BASE_URL') ? BASE_URL : '/';
        foreach ($items as &$row) {
            $isPage = ($row['tipo'] ?? 'artigo') === 'pagina';
            $slug = $row['slug'] ?: $row['id'];
            $row['url'] = $isPage
                ? ($base . 'page/' . $slug)
                : ($base . 'article/' . $slug . ($query !== '' ? '?q=' . urlencode($query) : ''));
        }
        unset($row);
        return $items;
    }
}
