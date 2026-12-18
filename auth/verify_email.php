<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

$token = $_GET['token'] ?? '';
$error = '';
$success = false;

// Validar formato do token (64 chars hex)
if (empty($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    $error = __('verify_token_invalid');
}

if (!$error) {
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email_token = :token AND email_token_expires > NOW()");
    $stmt->execute([':token' => $token]);
    $user = $stmt->fetch();

    if ($user) {
        $stmtUp = $pdo->prepare("UPDATE usuarios SET ativo = 1, email_token = NULL, email_token_expires = NULL WHERE id = :id");
        $stmtUp->execute([':id' => $user['id']]);
        $success = true;
    } else {
        $error = __('verify_token_expired');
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
    <title><?php echo __('verify_title'); ?> - <?php echo htmlspecialchars($siteName); ?></title>
    <link href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/css/app.css" rel="stylesheet">
    <script>
        const primaryHex = '<?php echo htmlspecialchars(getConfig('primary_color', '#2563eb'), ENT_QUOTES, 'UTF-8'); ?>';
        window.tailwind = window.tailwind || {}; window.tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: { primary: { 600: primaryHex, 700: primaryHex }, dark: { bg: '#0f172a', card: '#1e293b' } }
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
            <?php if ($success): ?>
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-emerald-500 text-white shadow-xl shadow-emerald-500/20 mb-6">
                    <i data-lucide="check-circle" class="w-8 h-8"></i>
                </div>
                <h2 class="text-3xl font-extrabold text-zinc-900 dark:text-white tracking-tight">
                    <?php echo __('verify_success_title'); ?>
                </h2>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                    <?php echo __('verify_success_msg'); ?>
                </p>
                <div class="mt-8">
                    <a href="<?php echo BASE_URL; ?>login" class="inline-flex items-center justify-center w-full py-4 px-8 bg-primary-600 text-white font-bold rounded-xl shadow-lg shadow-primary-500/30 transition-all hover:-translate-y-0.5">
                        <?php echo __('reset_go_login'); ?>
                    </a>
                </div>
            <?php else: ?>
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-rose-500 text-white shadow-xl shadow-rose-500/20 mb-6">
                    <i data-lucide="x-circle" class="w-8 h-8"></i>
                </div>
                <h2 class="text-3xl font-extrabold text-zinc-900 dark:text-white tracking-tight">
                    <?php echo __('verify_error_title'); ?>
                </h2>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                    <?php echo htmlspecialchars($error); ?>
                </p>
                <div class="mt-8">
                    <a href="<?php echo BASE_URL; ?>" class="text-sm font-semibold text-slate-400 hover:text-zinc-900 dark:hover:text-white transition-colors">
                        &larr; <?php echo __('login_back'); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>lucide.createIcons();</script>
</body>
</html>
