<?php
require_once '../includes/functions.php';

$token = $_POST['token'] ?? ($_GET['token'] ?? '');
$error = '';
$success = false;

// Validar formato do token (64 chars hex = 32 bytes)
if (empty($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    showError(__('reset_token_invalid'));
}

// Validar token e expiração
$stmt = $pdo->prepare("SELECT id FROM usuarios WHERE reset_token = :token AND reset_expires > NOW()");
$stmt->execute([':token' => $token]);
$user = $stmt->fetch();

if (!$user) {
    $error = __('reset_error');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    verificarCsrfToken($_POST['csrf_token'] ?? '');
    $nova_senha = $_POST['nova_senha'] ?? '';
    $confirma_senha = $_POST['confirma_senha'] ?? '';

    if ($nova_senha === $confirma_senha) {
        $validacao = validarSenhaForte($nova_senha);
        if ($validacao === true) {
            $hash = password_hash($nova_senha, PASSWORD_DEFAULT);
            $stmtUp = $pdo->prepare("UPDATE usuarios SET senha = :senha, reset_token = NULL, reset_expires = NULL WHERE id = :id");
            $stmtUp->execute([':senha' => $hash, ':id' => $user['id']]);
            $success = true;

            // Enviar email de confirmação de alteração de senha
            $stmtUser = $pdo->prepare("SELECT nome_completo, email FROM usuarios WHERE id = :id");
            $stmtUser->execute([':id' => $user['id']]);
            $userData = $stmtUser->fetch(PDO::FETCH_ASSOC);
            if ($userData) {
                $siteName = getConfig('site_name', 'Evo KB');
                $emailBody = __('email_password_changed_body', ['name' => htmlspecialchars($userData['nome_completo'])]);
                $emailBody .= "<p style='color:#dc2626; font-weight:bold;'>⚠ " . __('email_password_changed_warning') . "</p>";
                $emailHtml = emailTemplate(
                    __('email_password_changed_title'),
                    $emailBody
                );
                enviarEmail($userData['email'], __('email_password_changed_subject', ['site_name' => $siteName]), $emailHtml);
            }
        } else {
            $error = $validacao;
        }
    } else {
        $error = __('reset_mismatch');
    }
}

$siteName = getConfig('site_name', 'Evo KB');
?>
<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <?php $favicon = getConfig('favicon_url'); if($favicon): ?><link rel="shortcut icon" href="<?php echo $favicon; ?>" type="image/x-icon"><?php endif; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Definir Nova Senha - <?php echo htmlspecialchars($siteName); ?></title>
    <link href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/css/app.css" rel="stylesheet">
    <script>
        window.tailwind = window.tailwind || {}; window.tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: { primary: { 600: '#2563eb', 700: '#1d4ed8' }, dark: { bg: '#0f172a', card: '#1e293b' } }
                }
            }
        }
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark')
        }
    </script>
    <link href="<?php echo BASE_URL; ?>assets/style.css" rel="stylesheet">
    <script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/lucide/lucide.min.js"></script>
</head>
<body class="h-full bg-slate-50 dark:bg-zinc-950 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 transition-colors duration-300 font-sans">

    <div class="max-w-md w-full space-y-8">
        <div class="text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-primary-600 text-white shadow-xl shadow-primary-500/20 mb-6 -rotate-3">
                <i data-lucide="shield-check" class="w-8 h-8"></i>
            </div>
            <h2 class="text-3xl font-extrabold text-zinc-900 dark:text-white tracking-tight">
                <?php echo __('reset_password_label'); ?>
            </h2>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                <?php echo __('reset_password_subtitle'); ?>
            </p>
        </div>

        <div class="bg-white dark:bg-zinc-900 py-8 px-4 shadow-2xl ring-1 ring-primary-500/30 dark:ring-primary-500/30 sm:rounded-3xl sm:px-10">
            
            <?php if ($success): ?>
                <div class="text-center space-y-6">
                    <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-900/30 border-l-4 border-emerald-500 text-emerald-700 dark:text-emerald-300 text-sm font-bold">
                        <?php echo __('reset_success'); ?>
                    </div>
                    <a href="<?php echo BASE_URL; ?>login" class="inline-flex items-center justify-center w-full py-4 px-8 bg-primary-600 text-white font-bold rounded-xl shadow-lg shadow-primary-500/30 transition-all hover:-translate-y-0.5">
                        <?php echo __('reset_go_login'); ?>
                    </a>
                </div>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-900/30 border-l-4 border-rose-500 text-rose-700 dark:text-rose-300 text-sm font-medium">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if (!$error || $_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                    <form method="POST" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2 uppercase tracking-widest text-[10px]"><?php echo __('profile_new_password'); ?></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                    <i data-lucide="lock" class="w-5 h-5"></i>
                                </div>
                                <input type="password" id="nova_senha" name="nova_senha" required oninput="checkPasswordStrength(this.value)"
                                    class="appearance-none block w-full pl-10 pr-10 py-3 border border-slate-300 dark:border-slate-700 rounded-xl shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary-600 focus:border-transparent sm:text-sm bg-white dark:bg-slate-800 text-zinc-900 dark:text-white transition-all">
                                <button type="button" onclick="togglePassword('nova_senha', this)" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 transition-colors">
                                    <span class="icon-container"><i data-lucide="eye" class="w-5 h-5"></i></span>
                                </button>
                            </div>
                            
                            <div id="password-strength-container" class="hidden mt-3 space-y-1">
                                <p class="text-[10px] font-black uppercase tracking-widest text-zinc-900 dark:text-slate-400">
                                    <?php echo __('password_strength'); ?>: <span id="strength-text"></span>
                                </p>
                                <p id="password-guide" class="text-[9px] text-slate-400 leading-tight italic">
                                    <?php echo __('password_req_guide'); ?>
                                </p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2 uppercase tracking-widest text-[10px]"><?php echo __('profile_confirm_password'); ?></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                    <i data-lucide="check-square" class="w-5 h-5"></i>
                                </div>
                                <input type="password" id="confirma_senha" name="confirma_senha" required 
                                    class="appearance-none block w-full pl-10 pr-10 py-3 border border-slate-300 dark:border-slate-700 rounded-xl shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent sm:text-sm bg-white dark:bg-slate-800 text-zinc-900 dark:text-white transition-all">
                                <button type="button" onclick="togglePassword('confirma_senha', this)" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 transition-colors">
                                    <span class="icon-container"><i data-lucide="eye" class="w-5 h-5"></i></span>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="w-full py-4 bg-primary-600 text-white font-black rounded-xl shadow-lg shadow-primary-500/30 transition-all transform hover:-translate-y-0.5 active:scale-95">
                            <?php echo __('reset_btn'); ?>
                        </button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            const container = btn.querySelector('.icon-container');
            if (input.type === 'password') {
                input.type = 'text';
                container.innerHTML = '<i data-lucide="eye-off" class="w-5 h-5"></i>';
            } else {
                input.type = 'password';
                container.innerHTML = '<i data-lucide="eye" class="w-5 h-5"></i>';
            }
            lucide.createIcons();
        }

        function checkPasswordStrength(password) {
            const container = document.getElementById('password-strength-container');
            const textEl = document.getElementById('strength-text');
            const guideEl = document.getElementById('password-guide');
            
            if (password.length > 0) {
                container.classList.remove('hidden');
            } else {
                container.classList.add('hidden');
                return;
            }

            const hasLength = password.length >= 8;
            const hasUpper = /[A-Z]/.test(password);
            const hasLower = /[a-z]/.test(password);
            const hasNumber = /[0-9]/.test(password);
            const hasSpecial = /[^a-zA-Z0-9]/.test(password);

            const metCount = [hasLength, hasUpper, hasLower, hasNumber, hasSpecial].filter(Boolean).length;

            if (metCount <= 2) {
                textEl.textContent = "<?php echo __('password_weak'); ?>";
                textEl.className = 'text-rose-500';
                guideEl.className = 'text-[9px] text-rose-400 leading-tight italic';
            } else if (metCount < 5) {
                textEl.textContent = "<?php echo __('password_medium'); ?>";
                textEl.className = 'text-amber-500';
                guideEl.className = 'text-[9px] text-amber-400 leading-tight italic';
            } else {
                textEl.textContent = "<?php echo __('password_strong'); ?>";
                textEl.className = 'text-emerald-500 font-black';
                guideEl.className = 'text-[9px] text-emerald-500 leading-tight font-bold italic';
            }
        }
    </script>
</body>
</html>

