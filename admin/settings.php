<?php
require_once '../includes/auth.php';
verificarAdmin();
require_once '../config/db.php';
require_once '../includes/functions.php';

require __DIR__ . '/partials/settings/post_handler.php';
?>
<!DOCTYPE html>
<html lang="pt-BR" class="h-full">

<head>
    <?php $favicon = getConfig('favicon_url');
    if ($favicon): ?>
        <link rel="shortcut icon" href="<?php echo htmlspecialchars($favicon); ?>" type="image/x-icon"><?php endif; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('menu_config'); ?> - <?php echo htmlspecialchars($siteName); ?></title>
    <link href="<?php echo BASE_URL; ?>assets/style.css" rel="stylesheet">
    <script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/lucide/lucide.min.js"></script>
    <link href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/css/app.css" rel="stylesheet">
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .mask-fade-right {
            mask-image: linear-gradient(to right, black 85%, transparent 100%);
            -webkit-mask-image: linear-gradient(to right, black 85%, transparent 100%);
        }
        @media (min-width: 1024px) {
            .mask-fade-right { mask-image: none; -webkit-mask-image: none; }
        }
    </style>
</head>

<body class="bg-slate-50 dark:bg-zinc-950 text-zinc-900 dark:text-slate-100 transition-colors duration-300 min-h-full">

    <?php include '../includes/navbar.php'; ?>

    <main class="w-full px-4 sm:px-6 lg:px-8 py-8 md:py-12">

        <form id="settingsForm" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-10">
                <div>
                    <h1 class="text-4xl font-black tracking-tight text-zinc-900 dark:text-white uppercase">
                        <?php echo __('menu_config'); ?>
                    </h1>
                </div>
                <button type="submit"
                    class="px-8 py-3 bg-primary-600 text-white rounded-2xl font-black shadow-xl shadow-primary-500/20 transition-all flex items-center gap-2">
                    <i data-lucide="save" class="w-5 h-5"></i> <?php echo __('btn_save_changes'); ?>
                </button>
            </div>

            <?php if ($msg): ?>
                <div class="mb-8 p-4 bg-emerald-500 text-white rounded-2xl flex items-center gap-3 font-bold shadow-lg">
                    <i data-lucide="check-circle" class="w-5 h-5"></i> <?php echo htmlspecialchars($msg); ?>
                </div>
            <?php endif; ?>

            <?php if ($erro): ?>
                <div class="mb-8 p-4 bg-rose-500 text-white rounded-2xl flex items-center gap-3 font-bold shadow-lg">
                    <i data-lucide="alert-circle" class="w-5 h-5"></i> <?php echo htmlspecialchars($erro); ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <div class="lg:col-span-1">
                    <div class="sticky top-24 z-10">
                        <nav class="flex flex-row lg:flex-col overflow-x-auto lg:overflow-x-visible pb-4 lg:pb-0 space-x-2 lg:space-x-0 lg:space-y-1 no-scrollbar mask-fade-right lg:mask-none">
                            <?php
                            $tabs = [
                                '#geral' => ['icon' => 'settings', 'label' => __('settings_tab_general'), 'active' => true],
                                '#acesso' => ['icon' => 'lock', 'label' => __('settings_tab_access'), 'active' => false],
                                '#ia' => ['icon' => 'sparkles', 'label' => __('settings_tab_ai'), 'active' => false],
                                '#email' => ['icon' => 'mail', 'label' => __('settings_tab_email'), 'active' => false],
                                '#redes' => ['icon' => 'share-2', 'label' => __('settings_tab_social'), 'active' => false],
                                '#api' => ['icon' => 'code-2', 'label' => __('settings_tab_api'), 'active' => false],
                                '#cookies' => ['icon' => 'cookie', 'label' => __('settings_tab_cookies'), 'active' => false],
                                '#updates' => ['icon' => 'download-cloud', 'label' => __('menu_updates'), 'active' => false],
                            ];
                            foreach ($tabs as $href => $tab): ?>
                                <a href="<?php echo $href; ?>"
                                    class="nav-link flex-shrink-0 flex items-center gap-3 px-4 py-3 rounded-xl font-bold text-sm border-l-4 lg:border-l-4 border-b-4 lg:border-b-0 transition-all <?php echo $tab['active'] ? 'bg-white dark:bg-zinc-900 shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 text-primary-600 border-primary-600' : 'hover:bg-white dark:hover:bg-zinc-900 text-slate-500 border-transparent'; ?>">
                                    <i data-lucide="<?php echo $tab['icon']; ?>" class="w-4 h-4"></i> <?php echo $tab['label']; ?>
                                </a>
                            <?php endforeach; ?>
                        </nav>
                    </div>
                </div>

                <div class="lg:col-span-2 space-y-8">
                    <?php
                    require __DIR__ . '/partials/settings/section_general_access.php';
                    require __DIR__ . '/partials/settings/section_ai_email_social.php';
                    require __DIR__ . '/partials/settings/section_api_cookies_updates.php';
                    ?>
                </div>
            </div>
        </form>

    </main>

    <?php require __DIR__ . '/partials/settings/scripts.php'; ?>
</body>

</html>
