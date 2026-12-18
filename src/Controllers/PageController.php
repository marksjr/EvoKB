<?php

namespace App\Controllers;

use Core\Controller;
use App\Models\ArticleModel;
use Core\Database;
use App\Controllers\ErrorController;

class PageController extends Controller
{
    private $model;
    private $db;

    public function __construct()
    {
        $this->model = new ArticleModel();
        $this->db = Database::getInstance();
    }

    public function index()
    {
        exigirPermissao('paginas');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 15;
        
        $paginas = $this->model->paginate($page, $perPage, 'paginas');
        $totalPaginasCount = $this->model->countAll('paginas');
        $totalPaginas = ceil($totalPaginasCount / $perPage);

        $this->render('admin/pages/list', [
            'title' => __('menu_pages'),
            'paginas' => $paginas,
            'pagina' => $page,
            'totalPaginas' => $totalPaginas
        ]);
    }

    public function show($slug)
    {
        $statusFilter = "(p.status = 'publicado' OR (p.status IS NULL AND p.ativa = 1))";
        $isEditor = isset($_SESSION['usuario_nivel']) && in_array($_SESSION['usuario_nivel'], ['admin', 'editor'], true);
        if ($isEditor) {
            $statusFilter = "(p.status IN ('publicado', 'privado') OR (p.status IS NULL AND p.ativa = 1))";
        }

        $stmt = $this->db->prepare("SELECT p.* FROM paginas p WHERE p.slug = :s AND $statusFilter");
        $stmt->execute([':s' => $slug]);
        $pagina = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$pagina) {
            $errorController = new ErrorController();
            return $errorController->notFound();
        }

        $data = [
            'pagina' => $pagina,
            'title' => $pagina['titulo'] . " - " . getConfig('site_name', 'Evo KB')
        ];

        if ($pagina['tipo'] === 'links') {
            $stmtLinks = $this->db->prepare("SELECT * FROM links WHERE pagina_id = :pid ORDER BY ordem ASC");
            $stmtLinks->execute([':pid' => $pagina['id']]);
            $data['links'] = $stmtLinks->fetchAll(\PDO::FETCH_ASSOC);
        } elseif ($pagina['tipo'] === 'accordion') {
            $stmtAcc = $this->db->prepare("SELECT * FROM accordions WHERE pagina_id = :pid ORDER BY ordem ASC");
            $stmtAcc->execute([':pid' => $pagina['id']]);
            $data['accordions'] = $stmtAcc->fetchAll(\PDO::FETCH_ASSOC);
        }

        $this->render('pages/view', $data);
    }

    public function create()
    {
        exigirPermissao('paginas');
        $this->render('admin/pages/create', [
            'title' => __('menu_new_page')
        ]);
    }

    public function store()
    {
        exigirPermissao('paginas');
        verificarCsrfToken($_POST['csrf_token'] ?? '');
        
        $titulo = trim($_POST['titulo']);
        $tiposPermitidos = ['conteudo', 'links', 'accordion'];
        $statusPermitidos = ['publicado', 'privado', 'rascunho'];
        $tipo = in_array($_POST['tipo'] ?? '', $tiposPermitidos, true) ? $_POST['tipo'] : 'conteudo';
        $status = in_array($_POST['status'] ?? '', $statusPermitidos, true) ? $_POST['status'] : 'publicado';
        $slug = trim($_POST['slug'] ?? '');
        $conteudo = ($tipo === 'links' || $tipo === 'accordion') ? '' : sanitizeHtml($_POST['conteudo'] ?? '');
        
        if (empty($titulo)) {
            return $this->render('admin/pages/create', ['error' => "O título é obrigatório."]);
        }

        if (empty($slug)) { $slugBase = slugify($titulo); } else { $slugBase = slugify($slug); }
        $slug = $slugBase;
        $i = 1;
        while (!$this->model->isSlugUnique($slug, null, 'paginas')) { $slug = $slugBase . '-' . $i; $i++; }

        try {
            $this->db->beginTransaction();
            
            $stmt = $this->db->prepare("INSERT INTO paginas (titulo, slug, conteudo, tipo, status, ativa, data_criacao) VALUES (:t, :s, :c, :tp, :st, :a, :dt)");
            $stmt->execute([
                ':t' => $titulo, ':s' => $slug, ':c' => $conteudo, ':tp' => $tipo, 
                ':st' => $status, ':a' => ($status === 'publicado' ? 1 : 0), ':dt' => date('Y-m-d H:i:s')
            ]);
            $id = $this->db->lastInsertId();

            $this->processPageItems($id, $tipo);

            $this->db->commit();
            registrarLog('PAGE CREATED', "Página '$titulo' criada");
            $this->redirect('/admin/pages?msg=created');
        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log("Erro ao salvar página: " . $e->getMessage());
            return $this->render('admin/pages/create', ['error' => "Erro ao salvar página. Tente novamente."]);
        }
    }

    public function edit()
    {
        exigirPermissao('paginas');
        $id = $_GET['id'] ?? null;
        if (!$id) $this->redirect('/admin/pages');
        $pagina = $this->model->findById($id, 'paginas');
        if (!$pagina) $this->redirect('/admin/pages');
        $this->render('admin/pages/edit', ['title' => __('menu_pages'), 'pagina' => $pagina]);
    }

    public function update()
    {
        exigirPermissao('paginas');
        $id = $_GET['id'] ?? $_POST['id'] ?? null;
        if (!$id) $this->redirect('/admin/pages');

        verificarCsrfToken($_POST['csrf_token'] ?? '');
        
        $titulo = trim($_POST['titulo']);
        $tiposPermitidos = ['conteudo', 'links', 'accordion'];
        $statusPermitidos = ['publicado', 'privado', 'rascunho'];
        $tipo = in_array($_POST['tipo'] ?? '', $tiposPermitidos, true) ? $_POST['tipo'] : 'conteudo';
        $status = in_array($_POST['status'] ?? '', $statusPermitidos, true) ? $_POST['status'] : 'publicado';
        $slug = trim($_POST['slug'] ?? '');
        $conteudo = ($tipo === 'links' || $tipo === 'accordion') ? '' : sanitizeHtml($_POST['conteudo'] ?? '');

        if (empty($slug)) { $slugBase = slugify($titulo); } else { $slugBase = slugify($slug); }
        $slug = $slugBase;
        $i = 1;
        while (!$this->model->isSlugUnique($slug, $id, 'paginas')) { $slug = $slugBase . '-' . $i; $i++; }

        try {
            $this->db->beginTransaction();
            
            $stmt = $this->db->prepare("UPDATE paginas SET titulo = :t, slug = :s, conteudo = :c, tipo = :tp, status = :st, ativa = :a WHERE id = :id");
            $stmt->execute([
                ':t' => $titulo, ':s' => $slug, ':c' => $conteudo, ':tp' => $tipo, 
                ':st' => $status, ':a' => ($status === 'publicado' ? 1 : 0), ':id' => $id
            ]);

            $this->processPageItems($id, $tipo);

            $this->db->commit();
            registrarLog('PAGE EDITED', "Página '$titulo' editada");
            $this->redirect('/admin/pages?msg=updated');
        } catch (\Exception $e) {
            $this->db->rollBack();
            $pagina = $this->model->findById($id, 'paginas');
            error_log("Erro ao atualizar página: " . $e->getMessage());
            return $this->render('admin/pages/edit', ['error' => "Erro ao atualizar página. Tente novamente.", 'pagina' => $pagina]);
        }
    }

    private function processPageItems($id, $tipo)
    {
        if ($tipo === 'links') {
            $this->db->prepare("DELETE FROM links WHERE pagina_id = :id")->execute([':id' => $id]);
            if (isset($_POST['link_titulos'])) {
                foreach ($_POST['link_titulos'] as $idx => $t) {
                    $url = trim($_POST['link_urls'][$idx] ?? '');
                    $target = in_array($_POST['link_targets'][$idx] ?? '_self', ['_self', '_blank'], true) ? $_POST['link_targets'][$idx] : '_self';
                    if (!empty($t) && isSafeHref($url)) {
                        $st = $this->db->prepare("INSERT INTO links (pagina_id, titulo, url, target, categoria, ordem, icon) VALUES (?,?,?,?,?,?,?)");
                        $st->execute([$id, $t, $url, $target, $_POST['link_categorias'][$idx] ?? '', $idx, $_POST['link_icons'][$idx] ?? '']);
                    }
                }
            }
        } elseif ($tipo === 'accordion') {
            $this->db->prepare("DELETE FROM accordions WHERE pagina_id = :id")->execute([':id' => $id]);
            if (isset($_POST['accordion_titulos'])) {
                foreach ($_POST['accordion_titulos'] as $idx => $t) {
                    $cont = sanitizeHtml($_POST['accordion_conteudos'][$idx] ?? '');
                    if (!empty($t) && !empty($cont)) {
                        $st = $this->db->prepare("INSERT INTO accordions (pagina_id, titulo, conteudo, categoria, ordem) VALUES (?,?,?,?,?)");
                        $st->execute([$id, $t, $cont, $_POST['accordion_categorias'][$idx] ?? '', $idx]);
                    }
                }
            }
        }
    }

    public function delete()
    {
        exigirPermissao('paginas');
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        verificarCsrfToken($_POST['csrf_token'] ?? '');
        if ($id) {
            $this->model->delete($id, 'paginas');
            registrarLog('PAGE DELETED', "Página ID $id deletada");
        }
        $this->redirect('/admin/pages?msg=deleted');
    }
}
