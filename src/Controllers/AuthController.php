<?php

namespace App\Controllers;

use Core\Controller;
use App\Models\UserModel;

class AuthController extends Controller
{
    private $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function showLogin()
    {
        if (isset($_SESSION['usuario_id'])) {
            $this->redirect('/');
        }
        $data = ['title' => __('login_page_title')];
        if (!empty($_SESSION['google_login_error'])) {
            $data['error'] = $_SESSION['google_login_error'];
            unset($_SESSION['google_login_error']);
        }
        $this->render('auth/login', $data);
    }

    public function login()
    {
        verificarCsrfToken($_POST['csrf_token'] ?? '');
        $loginIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        if (!checkRateLimit('login_' . $loginIp, 10, 60)) {
            registrarLog('LOGIN BLOCKED (RATE LIMIT)', 'IP: ' . $loginIp);
            return $this->render('auth/login', ['error' => __('login_locked', ['minutes' => 1])]);
        }
        $identificador = trim($_POST['email'] ?? '');
        $senha = (string) ($_POST['senha'] ?? '');

        if (empty($identificador) || $senha === '') {
            return $this->render('auth/login', ['error' => __('msg_fill_all')]);
        }

        $usuario = $this->userModel->findByIdentifier($identificador);

        // Verificar se a conta está bloqueada usando o relógio do MySQL (evita bypass por timezone)
        if ($usuario && !empty($usuario['locked_until'])) {
            $remainingSec = $this->userModel->getLockRemainingSeconds((int) $usuario['id']);
            if ($remainingSec > 0) {
                $minutos = (int) ceil($remainingSec / 60);
                registrarLog('LOGIN BLOCKED', __('log_login_locked', ['user' => $identificador]));
                return $this->render('auth/login', ['error' => __('login_locked', ['minutes' => $minutos])]);
            } else {
                // Bloqueio expirou, resetar
                $this->userModel->resetLoginAttempts($usuario['id']);
                $usuario['login_attempts'] = 0;
                $usuario['locked_until'] = null;
            }
        }

        if ($usuario && password_verify($senha, $usuario['senha'])) {
            // Verificar se a conta está ativa
            if (empty($usuario['ativo'])) {
                registrarLog('LOGIN DENIED (INACTIVE)', __('log_login_inactive', ['user' => $identificador]));
                return $this->render('auth/login', ['error' => __('login_inactive')]);
            }

            // Login OK - resetar tentativas
            $this->userModel->resetLoginAttempts($usuario['id']);

            // Regenerar ID de sessão para prevenir session fixation
            session_regenerate_id(true);

            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['usuario_nome_completo'] = $usuario['nome_completo'];
            $_SESSION['usuario_nivel'] = $usuario['nivel'];

            $_SESSION['usuario_permissoes'] = [];
            if ($usuario['nivel'] === 'editor' && !empty($usuario['permissoes'])) {
                $_SESSION['usuario_permissoes'] = json_decode($usuario['permissoes'], true) ?: [];
            }

            registrarLog('LOGIN SUCCESS', __('log_login_success', ['user' => $identificador]));
            $this->redirect('/');
        } else {
            // Incrementar tentativas de login com backoff progressivo (mitiga DoS de conta)
            if ($usuario) {
                $attempts = ($usuario['login_attempts'] ?? 0) + 1;
                $maxAttempts = 5;
                $lockMinutes = $attempts >= 15 ? 30 : ($attempts >= 10 ? 15 : 5);
                $this->userModel->incrementLoginAttempts($usuario['id'], $attempts, $maxAttempts, $lockMinutes);
            }

            registrarLog('LOGIN FAILED', __('log_login_failed', ['user' => $identificador]));
            return $this->render('auth/login', ['error' => __('login_error')]);
        }
    }

    public function logout()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method Not Allowed');
        }
        verificarCsrfToken($_POST['csrf_token'] ?? '');
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();
        $this->redirect('/login');
    }

    public function showRegister()
    {
        if (getConfig('enable_public_registration', '0') != '1') {
            showError(__('register_msg_disabled'));
        }
        $this->render('auth/register', ['title' => __('register_title')]);
    }

    public function register()
    {
        if (getConfig('enable_public_registration', '0') != '1') {
            showError(__('register_msg_disabled'));
        }

        verificarCsrfToken($_POST['csrf_token'] ?? '');
        $regIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        if (!checkRateLimit('register_' . $regIp, 5, 60)) {
            return $this->render('auth/register', ['title' => __('register_title'), 'error' => __('login_locked', ['minutes' => 1])]);
        }

        $nome_completo = trim($_POST['nome_completo'] ?? '');
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $senha = (string) ($_POST['senha'] ?? '');
        $senha_confirm = (string) ($_POST['senha_confirm'] ?? '');

        $data = [
            'nome_completo' => $nome_completo,
            'nome' => $nome,
            'email' => $email,
            'title' => __('register_title')
        ];

        if (empty($nome_completo) || empty($nome) || empty($email) || $senha === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->render('auth/register', array_merge($data, ['error' => __('msg_fill_all')]));
        }

        if (!preg_match('/^[a-zA-Z0-9._]+$/', $nome)) {
            return $this->render('auth/register', array_merge($data, ['error' => __('register_username_hint')]));
        }

        if (($validacao = validarSenhaForte($senha)) !== true) {
            return $this->render('auth/register', array_merge($data, ['error' => $validacao]));
        }

        if ($senha !== $senha_confirm) {
            return $this->render('auth/register', array_merge($data, ['error' => __('reset_mismatch')]));
        }

        if ($this->userModel->exists($email, $nome)) {
            return $this->render('auth/register', array_merge($data, ['error' => __('register_error_exists')]));
        }

        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
        $requireVerification = getConfig('require_email_verification', '0') == '1';

        $createData = [
            'nome' => $nome,
            'nome_completo' => $nome_completo,
            'email' => $email,
            'senha' => $senhaHash,
            'nivel' => 'usuario'
        ];

        if ($requireVerification) {
            $emailToken = bin2hex(random_bytes(32));
            $createData['ativo'] = 0;
            $createData['email_token'] = $emailToken;
            $createData['email_token_hours'] = 24;
        }

        $success = $this->userModel->create($createData);

        if ($success) {
            $siteName = getConfig('site_name', 'Evo KB');
            $baseUrl = getBaseUrl();

            if ($requireVerification) {
                $verifyUrl = $baseUrl . "auth/verify-email?token=" . $emailToken;
                $emailBody = __('email_verify_body', ['name' => htmlspecialchars($nome_completo)]);
                $emailBody .= "<p style='color:#64748b; font-size:12px;'>" . __('email_verify_expires') . "</p>";
                $emailHtml = emailTemplate(
                    __('email_verify_title'),
                    $emailBody,
                    __('email_verify_btn'),
                    $verifyUrl
                );
                enviarEmail($email, __('email_verify_subject', ['site_name' => $siteName]), $emailHtml);
                return $this->render('auth/register', array_merge($data, ['success' => __('register_verify_sent')]));
            } else {
                $emailBody = __('email_welcome_body', ['name' => htmlspecialchars($nome_completo)]);
                $emailBody .= "<p><strong>" . __('email_welcome_username') . ":</strong> " . htmlspecialchars($nome) . "</p>";
                $emailHtml = emailTemplate(
                    __('email_welcome_title'),
                    $emailBody,
                    __('email_welcome_btn'),
                    $baseUrl . "login"
                );
                enviarEmail($email, __('email_welcome_subject', ['site_name' => $siteName]), $emailHtml);
                return $this->render('auth/register', array_merge($data, ['success' => __('register_msg_success')]));
            }
        } else {
            return $this->render('auth/register', array_merge($data, ['error' => __('register_msg_error')]));
        }
    }

    /**
     * Exibe confirmação explícita para vincular conta Google a uma conta local existente (P1-05).
     */
    public function showGoogleLink()
    {
        $pending = $_SESSION['pending_google_link'] ?? null;
        if (!is_array($pending) || ($pending['expires_at'] ?? 0) < time()) {
            unset($_SESSION['pending_google_link']);
            $this->redirect('/login');
        }
        $this->render('auth/google_link', [
            'title' => 'Vincular conta Google',
            'pendingEmail' => $pending['email'] ?? '',
        ]);
    }

    /**
     * Valida senha local e confirma vínculo explícito do google_id (evita account takeover por e-mail).
     */
    public function confirmGoogleLink()
    {
        verificarCsrfToken($_POST['csrf_token'] ?? '');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        if (!checkRateLimit('google_link_' . $ip, 5, 60)) {
            return $this->render('auth/google_link', [
                'title' => 'Vincular conta Google',
                'pendingEmail' => $_SESSION['pending_google_link']['email'] ?? '',
                'error' => __('login_locked', ['minutes' => 1]),
            ]);
        }

        $pending = $_SESSION['pending_google_link'] ?? null;
        if (!is_array($pending) || ($pending['expires_at'] ?? 0) < time()) {
            unset($_SESSION['pending_google_link']);
            $this->redirect('/login');
        }

        $senha = (string) ($_POST['senha'] ?? '');
        $usuario = $this->userModel->findById((int) $pending['user_id']);
        if (!$usuario || empty($usuario['ativo']) || !password_verify($senha, (string) $usuario['senha'])) {
            registrarLog('GOOGLE LINK FAILED', 'Falha na confirmação de vínculo Google para: ' . ($pending['email'] ?? ''));
            return $this->render('auth/google_link', [
                'title' => 'Vincular conta Google',
                'pendingEmail' => $pending['email'] ?? '',
                'error' => __('login_error'),
            ]);
        }

        $updateData = ['google_id' => $pending['google_id']];
        if (empty($usuario['avatar']) && !empty($pending['avatar'])) {
            $updateData['avatar'] = $pending['avatar'];
        }
        $this->userModel->update((int) $usuario['id'], $updateData);
        unset($_SESSION['pending_google_link']);

        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nome'] = $usuario['nome'];
        $_SESSION['usuario_nome_completo'] = $usuario['nome_completo'];
        $_SESSION['usuario_nivel'] = $usuario['nivel'];
        $_SESSION['usuario_permissoes'] = [];
        if ($usuario['nivel'] === 'editor' && !empty($usuario['permissoes'])) {
            $_SESSION['usuario_permissoes'] = json_decode($usuario['permissoes'], true) ?: [];
        }

        registrarLog('LOGIN SUCCESS', 'Google OAuth explicit link confirmed for: ' . $usuario['email']);
        $this->redirect('/');
    }
}
