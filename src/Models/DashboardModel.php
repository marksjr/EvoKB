<?php

namespace App\Models;

use Core\Database;

class DashboardModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getStats()
    {
        return [
            'totalArtigos' => $this->db->query("SELECT COUNT(*) FROM artigos")->fetchColumn(),
            'totalViews' => $this->db->query("SELECT SUM(views) FROM artigos")->fetchColumn() ?: 0,
            'totalUsuarios' => $this->db->query("SELECT COUNT(*) FROM usuarios")->fetchColumn(),
            'totalFeedbacks' => $this->db->query("SELECT COUNT(*) FROM feedback_artigos")->fetchColumn(),
            'totalComentarios' => $this->db->query("SELECT COUNT(*) FROM comentarios")->fetchColumn(),
        ];
    }

    public function getOnlineUsers($minutes = 15)
    {
        $minutes = max(1, (int) $minutes);
        $stmt = $this->db->prepare("
            SELECT COUNT(DISTINCT usuario_nome)
            FROM logs
            WHERE data_hora > DATE_SUB(NOW(), INTERVAL :min MINUTE)
              AND usuario_nome IS NOT NULL
              AND usuario_nome != ''
              AND usuario_nome != 'Sistema'
              AND acao NOT LIKE '%FAILED%'
              AND acao NOT LIKE '%BLOCKED%'
              AND acao NOT LIKE '%DENIED%'
              AND acao NOT LIKE '%SPAM%'
        ");
        $stmt->bindValue(':min', $minutes, \PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function getPendingReviews($limit = 5)
    {
        return [
            'count' => $this->db->query("SELECT COUNT(*) FROM artigos WHERE status = 'revisao_pendente'")->fetchColumn(),
            'list' => $this->db->query("SELECT id, titulo, slug FROM artigos WHERE status = 'revisao_pendente' ORDER BY data_criacao DESC LIMIT $limit")->fetchAll(\PDO::FETCH_ASSOC)
        ];
    }

    public function getTopArticles($limit = 10)
    {
        return $this->db->query("SELECT id, titulo, slug, views FROM artigos ORDER BY views DESC LIMIT $limit")->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getSearchMetrics()
    {
        $totalBuscas = $this->db->query("SELECT COUNT(*) FROM buscas_log")->fetchColumn() ?: 1;
        $buscasSucesso = $this->db->query("SELECT COUNT(*) FROM buscas_log WHERE resultados_count > 0")->fetchColumn();
        return [
            'total' => $totalBuscas,
            'taxaSucesso' => round(($buscasSucesso / $totalBuscas) * 100),
            'gaps' => $this->db->query("SELECT termo, COUNT(*) as qtd FROM buscas_log WHERE resultados_count = 0 GROUP BY termo ORDER BY qtd DESC LIMIT 10")->fetchAll(\PDO::FETCH_ASSOC)
        ];
    }

    public function getRecentActions($limit = 10)
    {
        return $this->db->query("SELECT usuario_nome, acao, detalhes, data_hora FROM logs ORDER BY data_hora DESC LIMIT $limit")->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getRecentComments($limit = 5)
    {
        return $this->db->query("
            SELECT c.*, u.nome as usuario_nome, a.titulo as artigo_titulo 
            FROM comentarios c 
            JOIN usuarios u ON c.usuario_id = u.id 
            JOIN artigos a ON c.artigo_id = a.id 
            ORDER BY c.data_comentario DESC LIMIT $limit
        ")->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getTrafficStats()
    {
        $stats = [];
        
        $hoje = date('Y-m-d');
        $stmt = $this->db->prepare("SELECT COUNT(DISTINCT ip_origem) FROM logs WHERE DATE(data_hora) = :d");
        $stmt->execute([':d' => $hoje]);
        $stats['hoje'] = $stmt->fetchColumn();

        $umaSemana = date('Y-m-d', strtotime('-7 days'));
        $stmt = $this->db->prepare("SELECT COUNT(DISTINCT ip_origem) FROM logs WHERE DATE(data_hora) >= :d");
        $stmt->execute([':d' => $umaSemana]);
        $stats['semana'] = $stmt->fetchColumn();

        $umMes = date('Y-m-d', strtotime('-30 days'));
        $stmt = $this->db->prepare("SELECT COUNT(DISTINCT ip_origem) FROM logs WHERE DATE(data_hora) >= :d");
        $stmt->execute([':d' => $umMes]);
        $stats['mes'] = $stmt->fetchColumn();

        return $stats;
    }

    public function getWeeklyTrend()
    {
        $dias = [];
        $dateKeys = [];
        for ($i = 6; $i >= 0; $i--) {
            $data = date('Y-m-d', strtotime("-$i days"));
            $dateKeys[] = $data;
            $dias[] = date('d/m', strtotime($data));
        }

        // 2 queries agregadas em vez de 14 queries em loop
        $startDate = $dateKeys[0];
        $stmtB = $this->db->prepare("SELECT DATE(data_busca) AS d, COUNT(*) AS total FROM buscas_log WHERE data_busca >= :start GROUP BY DATE(data_busca)");
        $stmtB->execute([':start' => $startDate . ' 00:00:00']);
        $buscasMap = $stmtB->fetchAll(\PDO::FETCH_KEY_PAIR) ?: [];

        $stmtA = $this->db->prepare("
            SELECT DATE(data_hora) AS d, COUNT(*) AS total
            FROM logs
            WHERE data_hora >= :start
              AND acao IN ('VISUALIZACAO_ARTIGO', 'ARTICLE VIEW', 'LOGIN_SUCESSO', 'LOGIN SUCCESS')
            GROUP BY DATE(data_hora)
        ");
        $stmtA->execute([':start' => $startDate . ' 00:00:00']);
        $acessosMap = $stmtA->fetchAll(\PDO::FETCH_KEY_PAIR) ?: [];

        $buscasDia = [];
        $acessosDia = [];
        foreach ($dateKeys as $dk) {
            $buscasDia[] = (int) ($buscasMap[$dk] ?? 0);
            $acessosDia[] = (int) ($acessosMap[$dk] ?? 0);
        }

        return ['dias' => $dias, 'buscas' => $buscasDia, 'acessos' => $acessosDia];
    }
}
