<?php
require_once __DIR__ . '/functions.php';

function verificarLogin() {
    if (!isset($_SESSION['usuario_id'])) {
        header("Location: " . BASE_URL . "login");
        exit;
    }
}

function verificarAdmin() {
    verificarLogin();
    if ($_SESSION['usuario_nivel'] !== 'admin') {
        showError("Acesso negado. Apenas administradores podem acessar esta página.");
    }
}

function verificarEditorOrAdmin() {
    verificarLogin();
    if ($_SESSION['usuario_nivel'] !== 'admin' && $_SESSION['usuario_nivel'] !== 'editor') {
        showError("Acesso negado. Permissão insuficiente.");
    }
}

/**
 * Verifica se o usuário tem permissão para um módulo específico.
 * Admins sempre têm permissão total.
 */
function temPermissao($modulo) {
    if (!isset($_SESSION['usuario_nivel'])) return false;
    if ($_SESSION['usuario_nivel'] === 'admin') return true;
    if ($_SESSION['usuario_nivel'] !== 'editor') return false;

    // Se for editor, verificar array de permissões na sessão
    $permissoes = $_SESSION['usuario_permissoes'] ?? [];
    return in_array($modulo, $permissoes);
}

/**
 * Bloqueia o acesso se o usuário não tiver a permissão necessária.
 */
function exigirPermissao($modulo) {
    verificarLogin();
    if (!temPermissao($modulo)) {
        showError("Você não tem permissão para acessar o módulo: " . ucfirst($modulo));
    }
}
?>
