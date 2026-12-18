<?php

namespace App\Controllers;

use Core\Controller;

/**
 * Controlador de unificação (P1-01): roteia páginas administrativas, de autenticação e utilitárias
 * remanescentes pelo Router oficial (com Middlewares, headers de segurança e bloqueio de .php diretos).
 */
class LegacyRouterController extends Controller
{
    private function dispatchScript(string $relativePath): void
    {
        $fullPath = ROOT_PATH . str_replace('/', DIRECTORY_SEPARATOR, ltrim($relativePath, '/'));
        if (!is_file($fullPath)) {
            $errorController = new ErrorController();
            $errorController->notFound();
            return;
        }
        $prevDir = getcwd();
        chdir(dirname($fullPath));
        try {
            global $pdo, $traducoesAtuais;
            require $fullPath;
        } finally {
            if ($prevDir !== false) {
                chdir($prevDir);
            }
        }
        exit;
    }

    public function settings(): void { $this->dispatchScript('admin/settings.php'); }
    public function menuManager(): void { $this->dispatchScript('admin/menu_manager.php'); }
    public function fileManager(): void { $this->dispatchScript('admin/file_manager.php'); }
    public function fileManagerApi(): void { $this->dispatchScript('admin/file_manager_ajax.php'); }
    public function comments(): void { $this->dispatchScript('admin/comments_list.php'); }
    public function apiLogs(): void { $this->dispatchScript('admin/api_logs.php'); }
    public function adminLogs(): void { $this->dispatchScript('admin/admin_logs.php'); }
    public function formCategories(): void { $this->dispatchScript('admin/form_categories.php'); }
    public function submissionsExport(): void { $this->dispatchScript('admin/form_submissions_export.php'); }

    public function profile(): void { $this->dispatchScript('auth/profile.php'); }
    public function forgotPassword(): void { $this->dispatchScript('auth/forgot_password.php'); }
    public function resetPassword(): void { $this->dispatchScript('auth/reset_password.php'); }
    public function verifyEmail(): void { $this->dispatchScript('auth/verify_email.php'); }
    public function googleCallback(): void { $this->dispatchScript('auth/google_callback.php'); }

    public function quickLinks(): void { $this->dispatchScript('quick_links.php'); }
    public function exportPdf(): void { $this->dispatchScript('export_pdf.php'); }
    public function sitemap(): void { $this->dispatchScript('sitemap.php'); }
    public function externalData(): void { $this->dispatchScript('api/external_data.php'); }
}
