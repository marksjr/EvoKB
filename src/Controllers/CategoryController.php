<?php

namespace App\Controllers;

use Core\Controller;
use Core\Database;

class CategoryController extends Controller
{
    public function index()
    {
        exigirPermissao('artigos');
        $db = Database::getInstance();

        $msg = '';
        $erro = '';

        // Criar categoria
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nova_categoria'])) {
            verificarCsrfToken($_POST['csrf_token'] ?? '');
            $nome = trim($_POST['nome']);
            if (!empty($nome)) {
                try {
                    $stmt = $db->prepare("INSERT INTO categorias (nome) VALUES (:nome)");
                    $stmt->execute([':nome' => $nome]);
                    registrarLog('CATEGORY CREATED', __('log_category_created', ['name' => $nome]));
                    $msg = __('cat_msg_success');
                } catch (\Exception $e) {
                    $erro = __('cat_msg_error');
                }
            }
        }

        $categorias = $db->query("SELECT * FROM categorias ORDER BY nome ASC")->fetchAll(\PDO::FETCH_ASSOC);

        $this->render('admin/categories/list', [
            'title' => __('menu_categories'),
            'categorias' => $categorias,
            'msg' => $msg,
            'erro' => $erro
        ]);
    }

    public function delete()
    {
        exigirPermissao('artigos');
        verificarCsrfToken($_POST['csrf_token'] ?? '');
        $db = Database::getInstance();

        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? $_GET['delete'] ?? 0);

        if ($id > 0) {
            // Fetch name for log
            $stmtName = $db->prepare("SELECT nome FROM categorias WHERE id = :id");
            $stmtName->execute([':id' => $id]);
            $nome = $stmtName->fetchColumn();

            $stmt = $db->prepare("DELETE FROM categorias WHERE id = :id");
            $stmt->execute([':id' => $id]);

            if ($nome) {
                registrarLog('CATEGORY DELETED', __('log_category_deleted', ['name' => $nome]));
            }
        }

        $this->redirect('/admin/categories');
    }
}
