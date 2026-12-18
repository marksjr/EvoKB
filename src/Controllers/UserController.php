<?php

namespace App\Controllers;

use Core\Controller;
use App\Models\UserModel;

class UserController extends Controller
{
    private $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function index()
    {
        exigirPermissao('usuarios');
        $is_admin = ($_SESSION['usuario_nivel'] === 'admin');

        $query = trim($_GET['q'] ?? '');
        $nivel = trim($_GET['nivel'] ?? '');
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = $this->userModel->search($query, $nivel, $page, 20);

        $this->render('admin/users/list', [
            'title' => __('menu_users'),
            'usuarios' => $result['users'],
            'is_admin' => $is_admin,
            'search' => $query,
            'nivel_filter' => $nivel,
            'page' => $result['page'],
            'totalPages' => $result['totalPages'],
            'total' => $result['total']
        ]);
    }

    public function create()
    {
        exigirPermissao('usuarios');
        $is_admin = ($_SESSION['usuario_nivel'] === 'admin');
        $all_permissions = $this->getAllPermissions();

        $this->render('admin/users/create', [
            'title' => __('users_create_title'),
            'is_admin' => $is_admin,
            'all_permissions' => $all_permissions
        ]);
    }

    public function store()
    {
        exigirPermissao('usuarios');
        verificarCsrfToken($_POST['csrf_token'] ?? '');
        $is_admin = ($_SESSION['usuario_nivel'] === 'admin');

        $nome = trim($_POST['nome']);
        $email = trim($_POST['email']);
        $senha = (string) ($_POST['senha'] ?? '');
        $external_id = trim($_POST['external_id'] ?? '') ?: null;
        $nome_completo = trim($_POST['nome_completo'] ?? '');
        $niveisPermitidos = ['admin', 'editor', 'usuario'];

        if ($is_admin) {
            $nivel = in_array($_POST['nivel'] ?? '', $niveisPermitidos, true) ? $_POST['nivel'] : 'usuario';
            $permEnviadas = isset($_POST['permissoes']) && is_array($_POST['permissoes']) ? $_POST['permissoes'] : [];
            $permValidas = array_values(array_intersect($permEnviadas, array_keys($this->getAllPermissions())));
            $permissoes = $permValidas ? json_encode($permValidas) : null;
        } else {
            // Editor não pode criar admin nem outro editor
            $nivel = 'usuario';
            $permissoes = null;
        }

        if (empty($nome) || empty($email) || $senha === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->render('admin/users/create', [
                'error' => __('msg_fill_all'),
                'is_admin' => $is_admin,
                'all_permissions' => $this->getAllPermissions()
            ]);
        }
        if ($this->userModel->emailExists($email)) {
            return $this->render('admin/users/create', [
                'error' => __('register_error_exists'),
                'is_admin' => $is_admin,
                'all_permissions' => $this->getAllPermissions()
            ]);
        }
        $senhaValidacao = validarSenhaForte($senha);
        if ($senhaValidacao !== true) {
            return $this->render('admin/users/create', [
                'error' => $senhaValidacao,
                'is_admin' => $is_admin,
                'all_permissions' => $this->getAllPermissions()
            ]);
        }

        $hash = password_hash($senha, PASSWORD_DEFAULT);
        
        try {
            $this->userModel->create([
                'nome' => $nome,
                'email' => $email,
                'senha' => $hash,
                'nivel' => $nivel,
                'external_id' => $external_id,
                'nome_completo' => $nome_completo,
                'permissoes' => $permissoes
            ]);
            registrarLog('USER CREATED', __('log_user_created', ['name' => $nome, 'email' => $email]));
            $this->redirect('/admin/users');
        } catch (\Exception $e) {
            return $this->render('admin/users/create', [
                'error' => "Erro ao criar usuário. Tente novamente.",
                'is_admin' => $is_admin,
                'all_permissions' => $this->getAllPermissions()
            ]);
        }
    }

    public function edit()
    {
        exigirPermissao('usuarios');
        $id = $_GET['id'] ?? null;
        if (!$id) $this->redirect('/admin/users');

        $user = $this->userModel->findById($id);
        if (!$user) $this->redirect('/admin/users');

        $is_admin = ($_SESSION['usuario_nivel'] === 'admin');
        $is_self = ($id == $_SESSION['usuario_id']);

        // Proteção: Somente Admins podem editar outros Admins ou outros Editores
        if (!$is_admin && !$is_self && $user['nivel'] !== 'usuario') {
            showError(__('form_error_edit_perm'));
        }

        $this->render('admin/users/edit', [
            'title' => __('users_edit_title'),
            'user' => $user,
            'is_admin' => $is_admin,
            'is_self' => $is_self,
            'all_permissions' => $this->getAllPermissions(),
            'user_permissions' => json_decode($user['permissoes'] ?? '[]', true) ?: []
        ]);
    }

    public function update()
    {
        exigirPermissao('usuarios');
        $id = $_GET['id'] ?? null;
        if (!$id) $this->redirect('/admin/users');

        verificarCsrfToken($_POST['csrf_token'] ?? '');
        $user = $this->userModel->findById($id);
        if (!$user) $this->redirect('/admin/users');

        $is_admin = ($_SESSION['usuario_nivel'] === 'admin');
        $is_self = ($id == $_SESSION['usuario_id']);

        if (!$is_admin && !$is_self && $user['nivel'] !== 'usuario') {
            showError(__('form_error_edit_perm'));
        }

        $emailNovo = trim($_POST['email'] ?? '');
        if ($emailNovo === '' || !filter_var($emailNovo, FILTER_VALIDATE_EMAIL)) {
            showError('E-mail inválido.');
        }
        $data = [
            'nome' => trim($_POST['nome']),
            'email' => $emailNovo,
            'external_id' => trim($_POST['external_id'] ?? '') ?: null,
            'nome_completo' => trim($_POST['nome_completo'] ?? '')
        ];

        $niveisPermitidos = ['admin', 'editor', 'usuario'];
        if ($is_admin && !$is_self) {
            $data['nivel'] = in_array($_POST['nivel'] ?? '', $niveisPermitidos, true) ? $_POST['nivel'] : 'usuario';
            $permEnviadas = isset($_POST['permissoes']) && is_array($_POST['permissoes']) ? $_POST['permissoes'] : [];
            $permValidas = array_values(array_intersect($permEnviadas, array_keys($this->getAllPermissions())));
            $data['permissoes'] = $permValidas ? json_encode($permValidas) : null;
            $data['ativo'] = (int) ($_POST['ativo'] ?? 1);
        }

        // Editor não pode alterar e-mail/senha de terceiros (anti account takeover)
        if (!$is_admin && !$is_self) {
            unset($data['email']);
            $_POST['senha'] = '';
        }

        // Validar unicidade de e-mail se estiver sendo alterado
        if (isset($data['email']) && $data['email'] !== $user['email'] && $this->userModel->emailExists($data['email'], (int) $id)) {
            showError('E-mail já está em uso por outro usuário.');
        }

        // Proteção: Editor não pode escalar nível para admin ou editor
        if (!$is_admin && isset($data['nivel']) && $data['nivel'] !== 'usuario') {
            $data['nivel'] = 'usuario';
            $data['permissoes'] = null;
        }

        $senhaAlterada = false;
        if (!empty($_POST['senha'])) {
            // Ao alterar a própria senha, exigir senha atual quando informada ou obrigatória
            if ($is_self) {
                $senhaAtual = (string) ($_POST['senha_atual'] ?? '');
                if ($senhaAtual === '' || !password_verify($senhaAtual, (string) $user['senha'])) {
                    showError('Informe corretamente sua senha atual para alterar a senha.');
                }
            }
            $senhaValidacao = validarSenhaForte((string) $_POST['senha']);
            if ($senhaValidacao !== true) {
                showError($senhaValidacao);
            }
            $data['senha'] = password_hash((string) $_POST['senha'], PASSWORD_DEFAULT);
            $senhaAlterada = true;
        }

        $this->userModel->update($id, $data);
        $loggedEmail = $data['email'] ?? $user['email'];
        $auditExtra = [];
        if (isset($data['nivel']) && $data['nivel'] !== $user['nivel']) {
            $auditExtra[] = "role:{$user['nivel']}->{$data['nivel']}";
        }
        if ($senhaAlterada) {
            $auditExtra[] = 'password_changed';
        }
        if (isset($data['email']) && $data['email'] !== $user['email']) {
            $auditExtra[] = 'email_changed';
        }
        $extraSuffix = $auditExtra ? ' [' . implode(', ', $auditExtra) . ']' : '';
        registrarLog('USER EDITED', __('log_user_edited', ['name' => $data['nome'], 'email' => $loggedEmail]) . $extraSuffix);
        $this->redirect('/admin/users');
    }

    public function delete()
    {
        exigirPermissao('usuarios');
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        verificarCsrfToken($_POST['csrf_token'] ?? '');
        
        if (!$id) {
            $this->redirect('/admin/users');
        }

        // Não permitir auto-exclusão
        if ($id == $_SESSION['usuario_id']) {
            $this->redirect('/admin/users?erro=auto_delete');
        }

        $user = $this->userModel->findById($id);
        if ($user) {
            $is_admin = ($_SESSION['usuario_nivel'] === 'admin');

            // Editor não pode excluir admin nem outro editor
            if (!$is_admin && $user['nivel'] !== 'usuario') {
                $this->redirect('/admin/users?erro=perm_denied');
                return;
            }

            $this->userModel->delete($id);
            registrarLog('USER DELETED', __('log_user_deleted', ['name' => $user['nome']]));
        }
        $this->redirect('/admin/users?msg=deleted');
    }

    private function getAllPermissions()
    {
        return [
            'artigos' => __('form_permission_artigos'),
            'comentarios' => __('form_permission_comentarios'),
            'paginas' => __('form_permission_paginas'),
            'formularios' => __('form_permission_formularios'),
            'respostas' => __('form_permission_respostas'),
            'media' => __('form_permission_media'),
            'menus' => __('form_permission_menus'),
            'traducoes' => __('form_permission_traducoes'),
            'usuarios' => __('form_permission_usuarios')
        ];
    }
}
