<?php
require_once '../includes/functions.php';

$siteName = getConfig('site_name', 'Evo KB');
$msg = '';
$error = '';
$reset_url = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Rate limiting (3 tentativas por minuto por IP)
    $fpIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    if (!checkRateLimit('forgot_' . $fpIp, 3, 60)) {
        $error = "Muitas tentativas. Aguarde um momento.";
        goto render_forgot;
    }

    verificarCsrfToken($_POST['csrf_token'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if ($user) {
        $token = bin2hex(random_bytes(32));

        // Usa relógio do MySQL (DATE_ADD(NOW(), ...)) para evitar divergência de timezone com reset_password.php
        $stmtUp = $pdo->prepare("UPDATE usuarios SET reset_token = :token, reset_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = :id");
        $stmtUp->execute([':token' => $token, ':id' => $user['id']]);
        
        $baseUrl = getBaseUrl();
        $reset_url = $baseUrl . "auth/reset-password?token=" . $token;
        $assunto = __('forgot_title') . " - " . $siteName;
        $emailBody = "<p>" . __('forgot_subtitle') . "</p>";
        $emailBody .= "<p style='color:#64748b; font-size:12px;'>" . __('forgot_link_expires') . "</p>";
        $mensagem = emailTemplate(__('forgot_title'), $emailBody, __('reset_btn'), $reset_url);

        if (!enviarEmail($email, $assunto, $mensagem)) {
            error_log('Password reset email failed for user id ' . (int) $user['id']);
            // Invalida token para não deixar credencial ativa sem entrega
            $stmtClear = $pdo->prepare("UPDATE usuarios SET reset_token = NULL, reset_expires = NULL WHERE id = :id");
            $stmtClear->execute([':id' => $user['id']]);
        }
    }
    // Mensagem idêntica para e-mail existente/inexistente e falha de envio (anti-enumeração e sem vazamento de token)
    $msg = __('forgot_msg_sent');
    $reset_url = '';
}

render_forgot:
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <?php $favicon = getConfig('favicon_url'); if($favicon): ?><link rel="shortcut icon" href="<?php echo $favicon; ?>" type="image/x-icon"><?php endif; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('forgot_title'); ?> - <?php echo htmlspecialchars($siteName); ?></title>
    <link href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/css/app.css" rel="stylesheet">
    <script>
        const primaryHex = '<?php echo htmlspecialchars(getConfig('primary_color', '#2563eb'), ENT_QUOTES, 'UTF-8'); ?>';
        window.tailwind = window.tailwind || {}; window.tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: { 
                        primary: { 
                            600: primaryHex, 
                            700: primaryHex,
                            500: primaryHex
                        }, 
                        dark: { bg: '#0f172a', card: '#1e293b' } 
                    }
                }
            }
        }
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark')
        }
    </script>
    <script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/lucide/lucide.min.js"></script>
</head>
<body class="min-h-screen bg-slate-50 dark:bg-zinc-950 flex items-center justify-center py-8 md:py-12 px-4 sm:px-6 lg:px-8 transition-colors duration-300 font-sans">

    <div class="max-w-md w-full space-y-8">
        <div class="text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-primary-600 text-white shadow-xl shadow-primary-500/20 mb-6 rotate-3">
                <i data-lucide="key-round" class="w-8 h-8"></i>
            </div>
            <h2 class="text-2xl md:text-3xl font-extrabold text-zinc-900 dark:text-white tracking-tight uppercase italic leading-tight">
                <?php echo __('forgot_title'); ?>
            </h2>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400 italic">
                <?php echo __('forgot_subtitle'); ?>
            </p>
        </div>
        
        <div class="bg-white dark:bg-zinc-900 py-8 px-6 md:px-10 shadow-2xl ring-1 ring-primary-500/30 dark:ring-primary-500/30 rounded-2xl md:rounded-3xl">
            
            <?php if ($error): ?>
                <div class="mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-900/30 border-l-4 border-rose-500 text-rose-700 dark:text-rose-300 text-sm font-medium">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($msg): ?>
                <div class="mb-6 p-4 rounded-2xl bg-blue-50 dark:bg-blue-900/30 border-l-4 border-blue-500 text-blue-700 dark:text-blue-300 text-sm font-medium">
                    <?php echo htmlspecialchars($msg); ?>
                </div>

            <?php endif; ?>

            <form class="space-y-6" action="<?php echo BASE_URL; ?>auth/forgot-password" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                <div>
                    <label for="email" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2 uppercase tracking-widest text-[10px]"><?php echo __('forgot_email_label'); ?></label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="mail" class="w-5 h-5"></i>
                        </div>
                        <input id="email" name="email" type="email" autocomplete="email" required 
                            class="appearance-none block w-full pl-10 pr-3 py-3 border border-slate-300 dark:border-slate-700 rounded-xl shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary-600 focus:border-transparent sm:text-sm bg-white dark:bg-slate-800 text-zinc-900 dark:text-white transition-all"
                            placeholder="<?php echo __('forgot_placeholder'); ?>">
                    </div>
                </div>

                <div>
                    <button type="submit" class="group relative w-full flex justify-center py-3.5 px-4 border border-transparent rounded-xl shadow-lg text-sm font-black text-white bg-primary-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-600 transition-all transform active:scale-95">
                        <?php echo __('forgot_btn'); ?>
                    </button>
                </div>
            </form>

            <div class="mt-8 pt-6 border-t border-slate-100 dark:border-slate-800 text-center">
                <a href="<?php echo BASE_URL; ?>login" class="inline-flex items-center text-sm font-bold text-slate-400 transition-colors gap-2">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <?php echo __('forgot_back_login'); ?>
                </a>
            </div>
        </div>
    </div>

    <script>lucide.createIcons();</script>
</body>
</html>

