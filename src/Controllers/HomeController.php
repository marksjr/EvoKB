<?php

namespace App\Controllers;

use Core\Controller;
use Core\Database;
use App\Services\SearchService;

class HomeController extends Controller
{
    public function index()
    {
        $db = Database::getInstance();
        $searchService = new SearchService();

        $busca = isset($_GET['q']) ? trim($_GET['q']) : '';
        $cat_id = isset($_GET['cat']) ? (int) $_GET['cat'] : 0;
        $tag_filter = isset($_GET['tag']) ? trim($_GET['tag']) : '';
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;

        $isEditor = isset($_SESSION['usuario_nivel']) && in_array($_SESSION['usuario_nivel'], ['admin', 'editor'], true);

        $searchResult = $searchService->searchUnified($db, $busca, $isEditor, $cat_id, $tag_filter, $page, $perPage);
        $resultados = $searchResult['items'];
        $totalResultados = $searchResult['total'];
        $page = $searchResult['page'];
        $totalPages = $searchResult['totalPages'];

        if (!empty($busca)) {
            registrarBusca($busca, $totalResultados);
        }

        // Lista de categorias para o seletor de busca (evita SQL direto na view)
        $allCategories = $db->query("SELECT id, nome FROM categorias ORDER BY nome ASC")->fetchAll(\PDO::FETCH_ASSOC);

        // Categorias + top artigos da Home sem N+1 (1 única query para artigos)
        $categoriasHome = [];
        if (empty($busca) && empty($tag_filter) && $cat_id === 0) {
            $categoriasHome = $searchService->getHomeCategoriesWithArticles($db, 5);
        }

        $siteTagline = getConfig('site_tagline');
        if (empty($siteTagline) || $siteTagline === 'Central de Conhecimento') {
            $siteTagline = __('site_tagline_default');
        }

        $this->render('home', [
            'resultados' => $resultados,
            'categoriasHome' => $categoriasHome,
            'allCategories' => $allCategories,
            'busca' => $busca,
            'cat_id' => $cat_id,
            'tag_filter' => $tag_filter,
            'siteTagline' => $siteTagline,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalResultados' => $totalResultados,
            'title' => getConfig('site_name', 'Evo KB') . " - " . $siteTagline
        ]);
    }

    /**
     * Página de Política de Privacidade e LGPD coerente com o banner de cookies (P2-04).
     */
    public function privacy()
    {
        $siteName = getConfig('site_name', 'Evo KB');
        $this->render('privacy', [
            'title' => 'Política de Privacidade e LGPD - ' . $siteName,
            'siteName' => $siteName,
            'supportEmail' => getConfig('support_email', ''),
            'logRetentionDays' => (int) getConfig('log_retention_days', 90),
            'cookieConsentDays' => (int) getConfig('cookie_consent_days', 365),
        ]);
    }
}
