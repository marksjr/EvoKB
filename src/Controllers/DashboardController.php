<?php

namespace App\Controllers;

use Core\Controller;
use App\Models\DashboardModel;

class DashboardController extends Controller
{
    private $model;

    public function __construct()
    {
        $this->model = new DashboardModel();
    }

    public function index()
    {
        $data = [
            'title' => __("dash_page_title"),
            'stats' => $this->model->getStats(),
            'onlineCount' => $this->model->getOnlineUsers(),
            'pending' => $this->model->getPendingReviews(),
            'topArticles' => $this->model->getTopArticles(),
            'searchMetrics' => $this->model->getSearchMetrics(),
            'recentActions' => $this->model->getRecentActions(),
            'recentComments' => $this->model->getRecentComments(),
            'traffic' => $this->model->getTrafficStats(),
            'trend' => $this->model->getWeeklyTrend(),
            'storage' => $this->getStorageSize(),
            'securityWarnings' => $this->getSecurityWarnings()
        ];

        // Cálculo de taxa de aprovação
        $totalFeedbacks = $data['stats']['totalFeedbacks'];
        $totalLikes = \Core\Database::getInstance()->query("SELECT COUNT(*) FROM feedback_artigos WHERE tipo = 'like'")->fetchColumn();
        $data['taxaAprovacao'] = $totalFeedbacks > 0 ? round(($totalLikes / $totalFeedbacks) * 100) : 0;

        $this->render('admin/dashboard', $data);
    }

    private function getStorageSize()
    {
        $uploadsDir = __DIR__ . '/../../uploads/';
        $totalStorage = 0;
        if (is_dir($uploadsDir)) {
            $files = array_diff(scandir($uploadsDir), array('.', '..'));
            foreach ($files as $f) {
                if (is_file($uploadsDir . $f)) {
                    $totalStorage += filesize($uploadsDir . $f);
                }
            }
        }
        return round($totalStorage / (1024 * 1024), 2) . ' MB';
    }

    private function getSecurityWarnings()
    {
        $warnings = [];
        if (DB_PASS === 'admin') {
            $warnings[] = __("dash_security_warn_db_pass");
        }

        $db = \Core\Database::getInstance();
        $stmt = $db->prepare("SELECT senha FROM usuarios WHERE nome = 'admin'");
        $stmt->execute();
        $adminUser = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($adminUser && password_verify('admin', $adminUser['senha'])) {
            $warnings[] = __("dash_security_warn_admin_pass");
        }
        return $warnings;
    }
}
