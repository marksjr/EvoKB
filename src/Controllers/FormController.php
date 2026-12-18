<?php

namespace App\Controllers;

use Core\Controller;
use App\Models\FormModel;

class FormController extends Controller
{
    private $model;

    public function __construct()
    {
        $this->model = new FormModel();
    }

    public function show($slug)
    {
        // This method can redirect to the old procedural script for now, 
        // or we could refactor the whole procedural script here.
        // For simplicity and backward compatibility with `form_view.php`
        // we'll include it directly so the route works.
        $_GET['slug'] = $slug;
        require_once __DIR__ . '/../../form_view.php';
    }

    public function submit($slug)
    {
        $_GET['slug'] = $slug;
        require_once __DIR__ . '/../../form_view.php';
    }

    public function index()
    {
        exigirPermissao('formularios');
        $forms = $this->model->getAllForms();
        $this->render('admin/forms/list', [
            'title' => __('menu_forms'),
            'forms' => $forms
        ]);
    }

    public function submissions()
    {
        exigirPermissao('respostas');
        $filters = [
            'category_id' => $_GET['category_id'] ?? null,
            'form_id' => $_GET['form_id'] ?? null
        ];

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 25;
        $total = $this->model->countSubmissions($filters);
        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $submissions = $this->model->getSubmissions($filters, $page, $perPage);
        $categories = $this->model->getAllCategories();
        $all_forms = $this->model->getFormsByCategory();

        $this->render('admin/submissions/list', [
            'title' => __('menu_form_submissions'),
            'submissions' => $submissions,
            'categories' => $categories,
            'all_forms' => $all_forms,
            'category_id' => $filters['category_id'],
            'form_id' => $filters['form_id'],
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total
        ]);
    }

    public function delete()
    {
        exigirPermissao('formularios');
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        verificarCsrfToken($_POST['csrf_token'] ?? '');
        if ($id) {
            $this->model->deleteForm($id);
            registrarLog('FORM DELETED', "Formulário ID $id deletado");
        }
        $this->redirect('/admin/forms?msg=deleted');
    }

    public function deleteSubmission()
    {
        exigirPermissao('respostas');
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        verificarCsrfToken($_POST['csrf_token'] ?? '');
        if ($id) {
            $this->model->deleteSubmission($id);
            registrarLog('SUBMISSION DELETED', "Resposta ID $id deletada");
        }
        $this->redirect('/admin/submissions?msg=deleted');
    }

    /**
     * Download autenticado de arquivos enviados em formulários armazenados fora do webroot público (P2-05).
     */
    public function downloadSubmissionFile()
    {
        exigirPermissao('respostas');
        $rawFile = trim((string) ($_GET['file'] ?? ''));
        $basename = basename(str_replace('\\', '/', $rawFile));
        if ($basename === '' || str_contains($basename, '..') || !preg_match('/^[a-zA-Z0-9._-]+$/', $basename)) {
            http_response_code(400);
            exit('Arquivo inválido.');
        }

        $allowedDirs = [
            ROOT_PATH . 'storage' . DIRECTORY_SEPARATOR . 'private_uploads' . DIRECTORY_SEPARATOR . 'form',
            ROOT_PATH . 'uploads' . DIRECTORY_SEPARATOR . 'form',
        ];

        $resolved = null;
        foreach ($allowedDirs as $dir) {
            $realDir = realpath($dir);
            if ($realDir === false) {
                continue;
            }
            $candidate = realpath($realDir . DIRECTORY_SEPARATOR . $basename);
            if ($candidate !== false && str_starts_with($candidate, rtrim($realDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) && is_file($candidate)) {
                $resolved = $candidate;
                break;
            }
        }

        if ($resolved === null) {
            http_response_code(404);
            exit('Arquivo não encontrado.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (finfo_file($finfo, $resolved) ?: 'application/octet-stream') : 'application/octet-stream';
        if ($finfo) {
            finfo_close($finfo);
        }

        // Nunca renderizar HTML/SVG inline
        $safeInline = in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'], true);
        $forceDownload = isset($_GET['download']) || !$safeInline;

        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . ($safeInline ? $mime : 'application/octet-stream'));
        header('Content-Length: ' . filesize($resolved));
        header('Content-Disposition: ' . ($forceDownload ? 'attachment' : 'inline') . '; filename="' . $basename . '"');
        readfile($resolved);
        exit;
    }

    public function viewSubmission()
    {
        exigirPermissao('respostas');
        $id = $_GET['id'] ?? null;
        if (!$id) {
            $this->redirect('/admin/submissions');
        }

        $msg = '';
        $erro = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificarCsrfToken($_POST['csrf_token'] ?? '');
            $new_status = $_POST['status'];

            if ($this->model->updateSubmissionStatus($id, $new_status)) {
                registrarLog('FORM SUBMISSION STATUS UPDATED', "Submission ID: $id (New Status: $new_status)");
                $msg = "Status atualizado com sucesso!";
            } else {
                $erro = "Erro ao atualizar status.";
            }
        }

        $submission = $this->model->getSubmissionById($id);
        if (!$submission) {
            $this->redirect('/admin/submissions');
        }

        $responses = json_decode($submission['data_json'], true);

        // Carregar estrutura do formulário para saber os tipos dos campos
        $form = $this->model->getFormById($submission['form_id']);
        $fieldTypes = [];
        if ($form && !empty($form['structure_json'])) {
            $structure = json_decode($form['structure_json'], true);
            if (is_array($structure)) {
                foreach ($structure as $field) {
                    $fieldTypes[$field['label']] = $field['type'] ?? 'text';
                }
            }
        }

        $this->render('admin/submissions/view', [
            'title' => __('form_view_submission'),
            'submission' => $submission,
            'responses' => $responses,
            'fieldTypes' => $fieldTypes,
            'msg' => $msg,
            'erro' => $erro
        ]);
    }

    public function create()
    {
        exigirPermissao('formularios');
        $categories = $this->model->getAllCategories();
        $this->render('admin/forms/create', [
            'title' => __('btn_create'),
            'categories' => $categories
        ]);
    }

    public function store()
    {
        exigirPermissao('formularios');
        verificarCsrfToken($_POST['csrf_token'] ?? '');

        $title = trim($_POST['title']);
        $slug = !empty($_POST['slug']) ? slugify($_POST['slug']) : slugify($title);
        $description = trim($_POST['description']);
        $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $require_login = isset($_POST['require_login']) ? 1 : 0;
        $limit_one = isset($_POST['limit_one']) ? 1 : 0;
        $notification_emails = trim($_POST['notification_emails']);
        $structure_json = $_POST['structure_json'];

        // Validar JSON
        json_decode($structure_json);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $erro = __('form_error_invalid_json') . json_last_error_msg();
        } elseif (empty($title)) {
            $erro = __('form_error_title_req');
        } else {
            // Verificar unicidade do slug
            if ($this->model->slugExists($slug)) {
                $slug .= '-' . time();
            }

            $data = [
                'title' => $title,
                'slug' => $slug,
                'description' => $description,
                'category_id' => $category_id,
                'require_login' => $require_login,
                'limit_one' => $limit_one,
                'notification_emails' => $notification_emails,
                'structure_json' => $structure_json
            ];

            if ($this->model->createForm($data)) {
                registrarLog(__('log_form_created'), __('log_form_detail') . $title);
                $this->redirect('/admin/forms?msg=success');
            } else {
                $erro = __('form_error_save');
            }
        }

        $categories = $this->model->getAllCategories();
        $this->render('admin/forms/create', [
            'title' => __('btn_create'),
            'categories' => $categories,
            'erro' => $erro,
            'post' => $_POST
        ]);
    }

    public function edit()
    {
        exigirPermissao('formularios');
        $id = $_GET['id'] ?? null;
        if (!$id) {
            $this->redirect('/admin/forms');
        }

        $form = $this->model->getFormById($id);
        if (!$form) {
            $this->redirect('/admin/forms');
        }

        $categories = $this->model->getAllCategories();
        $this->render('admin/forms/edit', [
            'title' => __('btn_edit'),
            'form' => $form,
            'categories' => $categories
        ]);
    }

    public function update()
    {
        exigirPermissao('formularios');
        $id = $_GET['id'] ?? null;
        if (!$id) {
            $this->redirect('/admin/forms');
        }

        verificarCsrfToken($_POST['csrf_token'] ?? '');

        $title = trim($_POST['title']);
        $slug = !empty($_POST['slug']) ? slugify($_POST['slug']) : slugify($title);
        $description = trim($_POST['description']);
        $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $require_login = isset($_POST['require_login']) ? 1 : 0;
        $limit_one = isset($_POST['limit_one']) ? 1 : 0;
        $notification_emails = trim($_POST['notification_emails']);
        $structure_json = $_POST['structure_json'];

        // Validar JSON
        json_decode($structure_json);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $erro = __('form_error_invalid_json') . json_last_error_msg();
        } elseif (empty($title)) {
            $erro = __('form_error_title_req');
        } else {
            // Verificar unicidade do slug
            if ($this->model->slugExists($slug, $id)) {
                $slug .= '-' . time();
            }

            $data = [
                'title' => $title,
                'slug' => $slug,
                'description' => $description,
                'category_id' => $category_id,
                'require_login' => $require_login,
                'limit_one' => $limit_one,
                'notification_emails' => $notification_emails,
                'structure_json' => $structure_json
            ];

            if ($this->model->updateForm($id, $data)) {
                registrarLog('FORM UPDATED', "Form: $title (ID: $id)");
                $this->redirect('/admin/forms?msg=updated');
            } else {
                $erro = __('form_error_save');
            }
        }

        $form = $this->model->getFormById($id);
        $categories = $this->model->getAllCategories();
        $this->render('admin/forms/edit', [
            'title' => __('btn_edit'),
            'form' => $form,
            'categories' => $categories,
            'erro' => $erro
        ]);
    }
}
