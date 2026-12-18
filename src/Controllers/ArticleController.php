<?php

namespace App\Controllers;

use Core\Controller;
use App\Models\ArticleModel;
use Core\Database;
use App\Controllers\ErrorController;

class ArticleController extends Controller
{
    private $model;

    public function __construct()
    {
        $this->model = new ArticleModel();
    }

    public function index()
    {
        exigirPermissao('artigos');

        $query = trim($_GET['q'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $categoriaId = trim($_GET['categoria'] ?? '');
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = $this->model->search($query, $status, $categoriaId, $page, 15);
        $categorias = $this->model->allCategories();

        $this->render('admin/articles/list', [
            'title' => __('menu_manage'),
            'artigos' => $result['articles'],
            'pagina' => $result['page'],
            'totalPaginas' => $result['totalPages'],
            'total' => $result['total'],
            'search' => $query,
            'status_filter' => $status,
            'categoria_filter' => $categoriaId,
            'categorias' => $categorias
        ]);
    }

    /**
     * Exibe um artigo publicamente.
     */
    public function show($slugOrId)
    {
        $db = Database::getInstance();
        
        $statusFilter = "(a.status = 'publicado' OR (a.status IS NULL AND a.ativa = 1))";
        $isEditor = isset($_SESSION['usuario_nivel']) && in_array($_SESSION['usuario_nivel'], ['admin', 'editor'], true);
        if ($isEditor) {
            $statusFilter = "(a.status IN ('publicado', 'privado') OR (a.status IS NULL AND a.ativa = 1))";
        }

        // Tentar buscar por slug primeiro
        $stmt = $db->prepare("SELECT a.*, c.nome as categoria_nome FROM artigos a LEFT JOIN categorias c ON a.categoria_id = c.id WHERE a.slug = :s AND $statusFilter");
        $stmt->execute([':s' => $slugOrId]);
        $artigo = $stmt->fetch(\PDO::FETCH_ASSOC);

        // Se não encontrar, tenta por ID
        if (!$artigo && is_numeric($slugOrId)) {
            $stmt = $db->prepare("SELECT a.*, c.nome as categoria_nome FROM artigos a LEFT JOIN categorias c ON a.categoria_id = c.id WHERE a.id = :id AND $statusFilter");
            $stmt->execute([':id' => $slugOrId]);
            $artigo = $stmt->fetch(\PDO::FETCH_ASSOC);
        }

        if (!$artigo) {
            $errorController = new ErrorController();
            return $errorController->notFound();
        }

        $id = $artigo['id'];
        
        // Incrementar views
        $db->prepare("UPDATE artigos SET views = views + 1 WHERE id = :id")->execute([':id' => $id]);

        // Feedback
        $stmtF = $db->prepare("SELECT 
            (SELECT COUNT(*) FROM feedback_artigos WHERE artigo_id = :id1 AND tipo = 'like') as likes, 
            (SELECT COUNT(*) FROM feedback_artigos WHERE artigo_id = :id2 AND tipo = 'dislike') as dislikes");
        $stmtF->execute([':id1' => $id, ':id2' => $id]);
        $feedback_counts = $stmtF->fetch(\PDO::FETCH_ASSOC);

        registrarLog('VISUALIZACAO_ARTIGO', 'Artigo ID ' . $id . ': ' . $artigo['titulo']);

        // Anexos
        $stmtA = $db->prepare("SELECT id, nome_original, caminho_arquivo, tamanho FROM anexos WHERE artigo_id = :id ORDER BY data_upload ASC");
        $stmtA->execute([':id' => $id]);
        $anexos = $stmtA->fetchAll(\PDO::FETCH_ASSOC);

        // Relacionados
        $relacionados = [];
        if (!empty($artigo['categoria_id'])) {
            $stmtR = $db->prepare("SELECT id, titulo, data_criacao, slug FROM artigos WHERE categoria_id = :cat AND id != :id AND ativa = 1 AND status = 'publicado' ORDER BY data_criacao DESC LIMIT 3");
            $stmtR->execute([':cat' => $artigo['categoria_id'], ':id' => $id]);
            $relacionados = $stmtR->fetchAll(\PDO::FETCH_ASSOC);
        }

        // Tags
        $stmtT = $db->prepare("SELECT t.nome FROM tags t JOIN artigo_tags at ON t.id = at.tag_id WHERE at.artigo_id = :id");
        $stmtT->execute([':id' => $id]);
        $tags = $stmtT->fetchAll(\PDO::FETCH_COLUMN);

        // Comentários
        $comentarios = [];
        if (getConfig('enable_comments', '0') == '1') {
            $stmtC = $db->prepare("SELECT c.*, u.nome as usuario_nome, u.nome_completo, u.nivel as usuario_nivel FROM comentarios c JOIN usuarios u ON c.usuario_id = u.id WHERE c.artigo_id = :aid ORDER BY c.data_comentario DESC");
            $stmtC->execute([':aid' => $id]);
            $comentarios = $stmtC->fetchAll(\PDO::FETCH_ASSOC);
        }

        $this->render('articles/view', [
            'artigo' => $artigo,
            'feedback_counts' => $feedback_counts,
            'relacionados' => $relacionados,
            'tags' => $tags,
            'comentarios' => $comentarios,
            'anexos' => $anexos,
            'title' => $artigo['titulo'] . " - " . getConfig('site_name', 'Evo KB')
        ]);
    }

    public function create()
    {
        exigirPermissao('artigos');
        $db = Database::getInstance();
        $categorias = $db->query("SELECT * FROM categorias ORDER BY nome ASC")->fetchAll(\PDO::FETCH_ASSOC);
        
        $this->render('admin/articles/create', [
            'title' => __('art_create_title'),
            'categorias' => $categorias
        ]);
    }

    public function store()
    {
        exigirPermissao('artigos');
        verificarCsrfToken($_POST['csrf_token'] ?? '');

        $titulo = trim($_POST['titulo']);
        $conteudo = sanitizeHtml($_POST['conteudo'] ?? '');
        $categoria_id = (int) $_POST['categoria_id'];
        $tags = trim($_POST['tags']);
        $resumo = trim($_POST['resumo']);
        $allowedStatuses = ['publicado', 'privado', 'rascunho', 'revisao_pendente'];
        $status = in_array($_POST['status'] ?? '', $allowedStatuses) ? $_POST['status'] : 'rascunho';
        
        if (empty($titulo) || empty($conteudo) || $categoria_id <= 0) {
            $db = Database::getInstance();
            $categorias = $db->query("SELECT * FROM categorias ORDER BY nome ASC")->fetchAll(\PDO::FETCH_ASSOC);
            return $this->render('admin/articles/create', [
                'error' => "Preencha os campos obrigatórios.",
                'categorias' => $categorias
            ]);
        }

        $slug = $this->generateUniqueSlug($titulo);

        // Lógica de aprovação para editores
        if ($_SESSION['usuario_nivel'] === 'editor' && getConfig('require_approval_for_editors', '0') == '1' && $status === 'publicado') {
            $status = 'revisao_pendente';
        }

        $this->model->create([
            'titulo' => $titulo,
            'slug' => $slug,
            'conteudo' => $conteudo,
            'resumo' => $resumo,
            'categoria_id' => $categoria_id,
            'usuario_id' => $_SESSION['usuario_id'],
            'tags' => $tags,
            'status' => $status,
            'ativa' => 1
        ], 'artigos');
        $newArticleId = (int) Database::getInstance()->lastInsertId();
        if ($newArticleId > 0) {
            $this->handleAttachments($newArticleId);
            if ($status === 'publicado') {
                (new \App\Services\RAGService())->indexArticle(Database::getInstance(), $newArticleId, $titulo, $conteudo, false);
            }
        }
        ApiController::invalidateAiCache();

        registrarLog('ARTICLE CREATED', __('log_article_created_status', ['title' => $titulo, 'status' => $status]));
        $this->redirect('/admin/articles?msg=created');
    }

    public function edit()
    {
        exigirPermissao('artigos');
        $id = $_GET['id'] ?? null;
        if (!$id) $this->redirect('/admin/articles');

        $artigo = $this->model->findById($id, 'artigos');
        if (!$artigo) $this->redirect('/admin/articles');

        $db = Database::getInstance();
        $categorias = $db->query("SELECT * FROM categorias ORDER BY nome ASC")->fetchAll(\PDO::FETCH_ASSOC);
        $stmtA = $db->prepare("SELECT id, nome_original, caminho_arquivo, tamanho, data_upload FROM anexos WHERE artigo_id = :id ORDER BY data_upload ASC");
        $stmtA->execute([':id' => (int) $id]);
        $anexos = $stmtA->fetchAll(\PDO::FETCH_ASSOC);

        $stmtVerCount = $db->prepare("SELECT COUNT(*) FROM artigo_versoes WHERE artigo_id = :id");
        $stmtVerCount->execute([':id' => (int) $id]);
        $versionsCount = (int) $stmtVerCount->fetchColumn();

        $this->render('admin/articles/edit', [
            'title' => __('art_edit_title'),
            'artigo' => $artigo,
            'categorias' => $categorias,
            'anexos' => $anexos,
            'versionsCount' => $versionsCount,
        ]);
    }

    public function update()
    {
        exigirPermissao('artigos');
        $id = $_GET['id'] ?? $_POST['id'] ?? null;
        if (!$id) $this->redirect('/admin/articles');

        verificarCsrfToken($_POST['csrf_token'] ?? '');

        $titulo = trim($_POST['titulo']);
        $conteudo = sanitizeHtml($_POST['conteudo'] ?? '');
        $categoria_id = (int) $_POST['categoria_id'];
        $tags = trim($_POST['tags']);
        $resumo = trim($_POST['resumo']);
        $allowedStatuses = ['publicado', 'privado', 'rascunho', 'revisao_pendente'];
        $status = in_array($_POST['status'] ?? '', $allowedStatuses) ? $_POST['status'] : 'rascunho';

        if (empty($titulo) || empty($conteudo) || $categoria_id <= 0) {
            return $this->render('admin/articles/edit', [
                'error' => __('msg_fill_all'),
                'artigo' => $this->model->findById($id, 'artigos'),
                'categorias' => Database::getInstance()->query("SELECT * FROM categorias ORDER BY nome ASC")->fetchAll(\PDO::FETCH_ASSOC)
            ]);
        }

        $slug = $this->generateUniqueSlug($titulo, $id);

        if ($_SESSION['usuario_nivel'] === 'editor' && getConfig('require_approval_for_editors', '0') == '1' && $status === 'publicado') {
            $status = 'revisao_pendente';
        }

        // Versiona o conteúdo atual antes de sobrescrever
        $atual = $this->model->findById($id, 'artigos');
        if ($atual) {
            try {
                $db = Database::getInstance();
                $stmtVer = $db->prepare("INSERT INTO artigo_versoes (artigo_id, usuario_id, titulo, conteudo, resumo) VALUES (:aid, :uid, :titulo, :conteudo, :resumo)");
                $stmtVer->execute([
                    ':aid' => $id,
                    ':uid' => $_SESSION['usuario_id'] ?? null,
                    ':titulo' => $atual['titulo'],
                    ':conteudo' => $atual['conteudo'],
                    ':resumo' => $atual['resumo'] ?? ''
                ]);
            } catch (\Exception $e) {
                error_log('Erro ao versionar artigo: ' . $e->getMessage());
            }
        }

        $this->model->update($id, [
            'titulo' => $titulo,
            'slug' => $slug,
            'conteudo' => $conteudo,
            'resumo' => $resumo,
            'categoria_id' => $categoria_id,
            'tags' => $tags,
            'status' => $status
        ], 'artigos');
        $this->handleAttachments((int) $id);
        $db = Database::getInstance();
        if ($status === 'publicado') {
            (new \App\Services\RAGService())->indexArticle($db, (int) $id, $titulo, $conteudo, false);
        } else {
            try {
                $db->prepare("DELETE FROM artigo_chunks WHERE artigo_id = :aid")->execute([':aid' => (int) $id]);
            } catch (\Throwable $e) {
            }
        }
        ApiController::invalidateAiCache();

        registrarLog('ARTICLE EDITED', __('log_article_edited_status', ['title' => $titulo, 'status' => $status]));
        $this->redirect('/admin/articles?msg=updated');
    }

    public function delete()
    {
        exigirPermissao('artigos');
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        verificarCsrfToken($_POST['csrf_token'] ?? '');
        if ($id) {
            $db = Database::getInstance();
            $stmtA = $db->prepare("SELECT caminho_arquivo FROM anexos WHERE artigo_id = :id");
            $stmtA->execute([':id' => (int) $id]);
            foreach ($stmtA->fetchAll(\PDO::FETCH_COLUMN) as $path) {
                $this->removePhysicalAttachment((string) $path);
            }
            $this->model->delete($id, 'artigos');
            ApiController::invalidateAiCache();
            registrarLog('ARTICLE DELETED', "Artigo ID $id deletado");
        }
        $this->redirect('/admin/articles?msg=deleted');
    }

    /**
     * Remove um anexo específico via POST autenticado + CSRF com validação de caminho (P2-03).
     */
    public function deleteAttachment()
    {
        exigirPermissao('artigos');
        verificarCsrfToken($_POST['csrf_token'] ?? '');
        $anexoId = (int) ($_POST['anexo_id'] ?? 0);
        $artigoId = (int) ($_POST['artigo_id'] ?? 0);

        if ($anexoId > 0) {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT id, artigo_id, nome_original, caminho_arquivo FROM anexos WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $anexoId]);
            $anexo = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($anexo) {
                $artigoId = (int) $anexo['artigo_id'];
                $this->removePhysicalAttachment((string) $anexo['caminho_arquivo']);
                $db->prepare("DELETE FROM anexos WHERE id = :id")->execute([':id' => $anexoId]);
                registrarLog('ATTACHMENT DELETED', "Anexo '{$anexo['nome_original']}' removido do artigo ID {$artigoId}");
            }
        }

        if ($artigoId > 0) {
            $this->redirect('/admin/articles/edit?id=' . $artigoId . '&msg=attachment_deleted');
        }
        $this->redirect('/admin/articles');
    }

    /**
     * Exibe histórico de versões de um artigo pelo Router (P2-03).
     */
    public function history()
    {
        exigirPermissao('artigos');
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            $this->redirect('/admin/articles');
        }
        $artigo = $this->model->findById($id, 'artigos');
        if (!$artigo) {
            $this->redirect('/admin/articles');
        }
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT v.*, u.nome AS autor_nome, u.nome_completo AS autor_nome_completo
            FROM artigo_versoes v
            LEFT JOIN usuarios u ON v.usuario_id = u.id
            WHERE v.artigo_id = :id
            ORDER BY v.data_versao DESC, v.id DESC
            LIMIT 100
        ");
        $stmt->execute([':id' => $id]);
        $versoes = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $this->render('admin/articles/history', [
            'title' => 'Histórico de Versões — ' . $artigo['titulo'],
            'artigo' => $artigo,
            'versoes' => $versoes,
        ]);
    }

    /**
     * Restaura uma versão anterior de artigo via POST + CSRF (P2-03).
     */
    public function restoreVersion()
    {
        exigirPermissao('artigos');
        verificarCsrfToken($_POST['csrf_token'] ?? '');
        $artigoId = (int) ($_POST['id'] ?? 0);
        $versaoId = (int) ($_POST['restore'] ?? 0);

        if ($artigoId <= 0 || $versaoId <= 0) {
            $this->redirect('/admin/articles');
        }

        $db = Database::getInstance();
        $atual = $this->model->findById($artigoId, 'artigos');
        $stmtV = $db->prepare("SELECT * FROM artigo_versoes WHERE id = :vid AND artigo_id = :aid LIMIT 1");
        $stmtV->execute([':vid' => $versaoId, ':aid' => $artigoId]);
        $versao = $stmtV->fetch(\PDO::FETCH_ASSOC);

        if (!$atual || !$versao) {
            $this->redirect('/admin/articles');
        }

        // Salva snapshot do estado atual antes de restaurar
        $db->prepare("INSERT INTO artigo_versoes (artigo_id, usuario_id, titulo, conteudo, resumo) VALUES (:aid, :uid, :titulo, :conteudo, :resumo)")
            ->execute([
                ':aid' => $artigoId,
                ':uid' => $_SESSION['usuario_id'] ?? null,
                ':titulo' => $atual['titulo'],
                ':conteudo' => $atual['conteudo'],
                ':resumo' => $atual['resumo'] ?? '',
            ]);

        $novoStatus = $atual['status'] ?? 'rascunho';
        if (($_SESSION['usuario_nivel'] ?? '') === 'editor' && getConfig('require_approval_for_editors', '0') == '1' && $novoStatus === 'publicado') {
            $novoStatus = 'revisao_pendente';
        }

        $conteudoRestaurado = sanitizeHtml((string) ($versao['conteudo'] ?? ''));
        $this->model->update($artigoId, [
            'titulo' => (string) $versao['titulo'],
            'conteudo' => $conteudoRestaurado,
            'resumo' => (string) ($versao['resumo'] ?? ''),
            'status' => $novoStatus,
        ], 'artigos');

        if ($novoStatus === 'publicado') {
            (new \App\Services\RAGService())->indexArticle($db, $artigoId, (string) $versao['titulo'], $conteudoRestaurado, false);
        }
        ApiController::invalidateAiCache();
        registrarLog('ARTICLE VERSION RESTORED', "Artigo ID {$artigoId} restaurado para versão ID {$versaoId}");
        $this->redirect('/admin/articles/history?id=' . $artigoId . '&msg=restored');
    }

    /**
     * Lista artigos aguardando aprovação editorial (somente admin — P2-03).
     */
    public function pendingReviews()
    {
        verificarAdmin();
        $db = Database::getInstance();
        $stmt = $db->query("
            SELECT a.id, a.titulo, a.slug, a.resumo, a.data_criacao, a.status,
                   c.nome AS categoria_nome,
                   u.nome AS autor_nome, u.nome_completo AS autor_nome_completo, u.email AS autor_email
            FROM artigos a
            LEFT JOIN categorias c ON a.categoria_id = c.id
            LEFT JOIN usuarios u ON a.usuario_id = u.id
            WHERE a.status = 'revisao_pendente'
            ORDER BY a.data_criacao ASC
            LIMIT 100
        ");
        $pendentes = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $this->render('admin/articles/reviews', [
            'title' => 'Fila de Aprovação Editorial',
            'pendentes' => $pendentes,
        ]);
    }

    /**
     * Aprova e publica artigo em revisao_pendente via POST + CSRF com notificação ao editor (P2-03).
     */
    public function approve()
    {
        verificarAdmin();
        verificarCsrfToken($_POST['csrf_token'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            $this->redirect('/admin/articles/reviews');
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT a.*, u.email AS autor_email, u.nome_completo AS autor_nome_completo, u.nome AS autor_nome
            FROM artigos a
            LEFT JOIN usuarios u ON a.usuario_id = u.id
            WHERE a.id = :id LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $artigo = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($artigo && ($artigo['status'] ?? '') === 'revisao_pendente') {
            $this->model->update($id, ['status' => 'publicado', 'ativa' => 1], 'artigos');
            (new \App\Services\RAGService())->indexArticle($db, $id, (string) $artigo['titulo'], (string) $artigo['conteudo'], false);
            ApiController::invalidateAiCache();
            registrarLog('ARTICLE APPROVED', "Artigo ID {$id} ('{$artigo['titulo']}') aprovado e publicado");
            $this->notifyAuthorEditorial($artigo, true, '');
        }
        $this->redirect('/admin/articles/reviews?msg=approved');
    }

    /**
     * Rejeita artigo em revisao_pendente retornando para rascunho via POST + CSRF com notificação (P2-03).
     */
    public function reject()
    {
        verificarAdmin();
        verificarCsrfToken($_POST['csrf_token'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);
        $motivo = trim((string) ($_POST['motivo'] ?? ''));
        if ($id <= 0) {
            $this->redirect('/admin/articles/reviews');
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT a.*, u.email AS autor_email, u.nome_completo AS autor_nome_completo, u.nome AS autor_nome
            FROM artigos a
            LEFT JOIN usuarios u ON a.usuario_id = u.id
            WHERE a.id = :id LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $artigo = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($artigo && ($artigo['status'] ?? '') === 'revisao_pendente') {
            $this->model->update($id, ['status' => 'rascunho'], 'artigos');
            registrarLog('ARTICLE REJECTED', "Artigo ID {$id} ('{$artigo['titulo']}') rejeitado" . ($motivo !== '' ? ": {$motivo}" : ''));
            $this->notifyAuthorEditorial($artigo, false, $motivo);
        }
        $this->redirect('/admin/articles/reviews?msg=rejected');
    }

    private function notifyAuthorEditorial(array $artigo, bool $approved, string $motivo): void
    {
        $email = trim((string) ($artigo['autor_email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        $siteName = getConfig('site_name', 'Evo KB');
        $autorNome = htmlspecialchars((string) ($artigo['autor_nome_completo'] ?: $artigo['autor_nome'] ?: 'Editor'));
        $titulo = htmlspecialchars((string) $artigo['titulo']);
        if ($approved) {
            $subject = "[{$siteName}] Artigo aprovado e publicado: {$artigo['titulo']}";
            $body = "<p>Olá, {$autorNome}!</p><p>Seu artigo <strong>{$titulo}</strong> foi aprovado e publicado na base de conhecimento.</p>";
            $btnUrl = getBaseUrl() . 'article/' . ($artigo['slug'] ?: $artigo['id']);
            $btnText = 'Visualizar artigo';
        } else {
            $subject = "[{$siteName}] Revisão solicitada para o artigo: {$artigo['titulo']}";
            $body = "<p>Olá, {$autorNome}!</p><p>Seu artigo <strong>{$titulo}</strong> retornou para <em>Rascunho</em> para ajustes.</p>";
            if ($motivo !== '') {
                $body .= '<p><strong>Observações do revisor:</strong> ' . nl2br(htmlspecialchars($motivo)) . '</p>';
            }
            $btnUrl = getBaseUrl() . 'admin/articles/edit?id=' . (int) $artigo['id'];
            $btnText = 'Editar artigo';
        }
        $html = emailTemplate($approved ? 'Artigo Aprovado' : 'Ajustes Solicitados', $body, $btnText, $btnUrl);

        // Enfileira se tabela email_queue existir; fallback para envio direto
        if (class_exists(\App\Services\EmailQueueService::class)) {
            \App\Services\EmailQueueService::enqueueOrSend(Database::getInstance(), $email, $subject, $html);
        } else {
            @enviarEmail($email, $subject, $html);
        }
    }

    private function removePhysicalAttachment(string $storedPath): void
    {
        $basename = basename(str_replace('\\', '/', $storedPath));
        if ($basename === '' || str_contains($basename, '..')) {
            return;
        }
        $uploadsRoot = realpath(ROOT_PATH . 'uploads');
        if ($uploadsRoot === false) {
            return;
        }
        $candidate = realpath($uploadsRoot . DIRECTORY_SEPARATOR . $basename);
        if ($candidate !== false && str_starts_with($candidate, rtrim($uploadsRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) && is_file($candidate)) {
            @unlink($candidate);
        }
    }

    private function handleAttachments($articleId)
    {
        if (empty($_FILES['anexos']) || empty($_FILES['anexos']['name']) || empty($_FILES['anexos']['name'][0])) {
            return;
        }
        $maxSize = (int) getConfig('max_upload_size', 10) * 1024 * 1024;
        $allowedExts = array_filter(array_map('trim', explode(',', strtolower((string) getConfig('allowed_extensions', 'jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,zip,mp4,mov,avi')))));
        $forbiddenExts = ['php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phps', 'phar', 'svg', 'svgz', 'html', 'htm', 'xhtml', 'shtml', 'js', 'exe', 'sh', 'bat', 'cmd'];
        $allowedExts = array_diff($allowedExts, $forbiddenExts);
        $uploadDir = ROOT_PATH . 'uploads' . DIRECTORY_SEPARATOR;
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }
        $files = $_FILES['anexos'];
        $count = is_array($files['name']) ? count($files['name']) : 0;
        $db = Database::getInstance();
        for ($i = 0; $i < $count; $i++) {
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
            $orig = (string) $files['name'][$i];
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExts, true)) continue;
            if ((int) $files['size'][$i] > $maxSize) continue;
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? finfo_file($finfo, $files['tmp_name'][$i]) : '';
            if ($finfo) finfo_close($finfo);
            if (in_array($mime, ['application/x-php', 'application/x-httpd-php', 'text/x-php', 'image/svg+xml', 'text/html', 'application/x-sh', 'application/x-executable'], true)) continue;
            $finalName = bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
            if (move_uploaded_file($files['tmp_name'][$i], $uploadDir . $finalName)) {
                try {
                    $stmt = $db->prepare("INSERT INTO anexos (artigo_id, nome_original, caminho_arquivo, tamanho) VALUES (:aid, :nome, :caminho, :tamanho)");
                    $stmt->execute([
                        ':aid' => $articleId,
                        ':nome' => $orig,
                        ':caminho' => BASE_URL . 'uploads/' . $finalName,
                        ':tamanho' => (int) $files['size'][$i]
                    ]);
                } catch (\Exception $e) {
                    error_log('Erro ao registrar anexo: ' . $e->getMessage());
                }
            }
        }
    }

    private function generateUniqueSlug($title, $id = null)
    {
        $slugBase = slugify($title);
        $slug = $slugBase;
        $i = 1;
        while (!$this->model->isSlugUnique($slug, $id, 'artigos')) {
            $slug = $slugBase . '-' . $i;
            $i++;
        }
        return $slug;
    }
}
