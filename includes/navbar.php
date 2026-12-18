<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
$usuarioNivel = isset($_SESSION['usuario_nivel']) ? $_SESSION['usuario_nivel'] : null;
$usuarioNome = isset($_SESSION['usuario_nome']) ? $_SESSION['usuario_nome'] : null;
$usuarioNomeCompleto = isset($_SESSION['usuario_nome_completo']) ? $_SESSION['usuario_nome_completo'] : null;
$siteLogo = getConfig('site_logo_url', '');
$logoType = getConfig('logo_type', 'text');
$logoText = getConfig('logo_text', '');
$logoUpload = getConfig('logo_upload_path', '');
$siteName = getConfig('site_name', 'Evo KB');
$favicon = getConfig('favicon_url', '');
$primaryColor = getConfig('primary_color', '#2563eb');

// --- Busca de Menus ---
$stmtMenus = $pdo->query("SELECT id, titulo, url, target, parent_id, icone FROM menus WHERE posicao = 'header' ORDER BY parent_id ASC, ordem ASC");
$allHeaderMenus = $stmtMenus->fetchAll(PDO::FETCH_ASSOC);

// --- Busca de Idiomas ---
$stmtIdiomas = $pdo->query("SELECT codigo, nome FROM idiomas WHERE ativo = 1 ORDER BY nome ASC");
$allIdiomas = $stmtIdiomas->fetchAll(PDO::FETCH_ASSOC);

$menuTree = [];
foreach ($allHeaderMenus as $m) {
    if ($m['parent_id'] === null) {
        $menuTree[$m['id']] = $m;
        $menuTree[$m['id']]['submenus'] = [];
    } else {
        if (isset($menuTree[$m['parent_id']])) {
            $menuTree[$m['parent_id']]['submenus'][] = $m;
        }
    }
}
?>

<!-- DNS Prefetch / Preconnect -->





<!-- Tailwind CSS & Configuration -->
<script>
    const primaryHex = '<?php echo htmlspecialchars($primaryColor ?? '#2563eb', ENT_QUOTES, 'UTF-8'); ?>';

    // Função simples para gerar tons (clarear/escurecer)
    function adjustColor(hex, percent) {
        const num = parseInt(hex.replace("#", ""), 16);
        const amt = Math.round(2.55 * percent);
        const R = (num >> 16) + amt;
        const G = (num >> 8 & 0x00FF) + amt;
        const B = (num & 0x0000FF) + amt;
        return "#" + (0x1000000 + (R < 255 ? R < 0 ? 0 : R : 255) * 0x10000 + (G < 255 ? G < 0 ? 0 : G : 255) * 0x100 + (B < 255 ? B < 0 ? 0 : B : 255)).toString(16).slice(1);
    }

    window.tailwind = window.tailwind || {}; window.tailwind.config = {
        darkMode: 'class',
        theme: {
            extend: {
                colors: {
                    primary: {
                        50: adjustColor(primaryHex, 90),
                        100: adjustColor(primaryHex, 80),
                        200: adjustColor(primaryHex, 60),
                        300: adjustColor(primaryHex, 40),
                        400: adjustColor(primaryHex, 20),
                        500: primaryHex, // Usando a cor escolhida como base 500/600
                        600: primaryHex,
                        700: adjustColor(primaryHex, -15),
                        800: adjustColor(primaryHex, -30),
                        900: adjustColor(primaryHex, -45),
                        950: adjustColor(primaryHex, -60)
                    },
                    dark: {
                        bg: '#09090b', /* Zinc 950 */
                        card: '#121214', /* Zinc 900 */
                        border: '#27272a' /* Zinc 800 */
                    }
                },
                fontFamily: {
                    sans: ['Inter', 'sans-serif'],
                }
            }
        }
    }
</script>
<style>
    :root {
        --primary-color: <?php echo $primaryColor; ?>;
    }
    .prose a { color: var(--primary-color) !important; }
    .dark .prose a { color: var(--primary-color) !important; filter: brightness(1.2); }
</style>
<!-- Initialize Theme Immediately to prevent flash -->
<script>
    if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark')
    } else {
        document.documentElement.classList.remove('dark')
    }
</script>

<!-- Lucide Icons (CDN) -->
<script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/lucide/lucide.min.js"></script>

<nav
    class="sticky top-0 z-50 w-full backdrop-blur-lg bg-white/80 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-slate-800 transition-colors duration-300">
    <div class="max-w-[95%] mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">

            <!-- Logo -->
            <div class="flex-shrink-0 flex items-center">
                <a href="<?php echo BASE_URL; ?>" class="flex items-center gap-3 group">
                    <?php
                    if ($logoType === 'upload' && !empty($logoUpload)): ?>
                        <img class="h-10 w-auto transition-transform group-hover:scale-105"
                            src="<?php echo htmlspecialchars($logoUpload); ?>"
                            alt="<?php echo htmlspecialchars($siteName); ?>">
                    <?php elseif ($logoType === 'url' && !empty($siteLogo)): ?>
                        <img class="h-10 w-auto transition-transform group-hover:scale-105"
                            src="<?php echo htmlspecialchars($siteLogo); ?>"
                            alt="<?php echo htmlspecialchars($siteName); ?>">
                    <?php elseif ($logoType === 'custom_text' && !empty($logoText)): ?>
                        <span
                            class="font-black text-2xl tracking-tighter text-zinc-900 dark:text-white"><?php echo htmlspecialchars($logoText); ?></span>
                    <?php else: ?>
                        <span
                            class="font-black text-2xl tracking-tighter text-zinc-900 dark:text-white"><?php echo htmlspecialchars($siteName); ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <!-- Desktop Menu -->
            <div class="hidden md:flex md:items-center md:space-x-6">
                <a href="<?php echo BASE_URL; ?>"
                    class="text-sm font-medium text-slate-600 dark:text-slate-300 dark:transition-colors"><?php echo __('menu_home'); ?></a>

                <!-- Dynamic Menus -->
                <?php foreach ($menuTree as $item): ?>
                    <?php if (empty($item['submenus'])): ?>
                        <a href="<?php echo htmlspecialchars($item['url']); ?>"
                            target="<?php echo htmlspecialchars($item['target'] ?? '_self'); ?>"
                            class="flex items-center gap-2 text-sm font-medium text-slate-600 dark:text-slate-300 dark:transition-colors">
                            <?php if (!empty($item['icone'])): ?>
                                <i data-lucide="<?php echo htmlspecialchars($item['icone']); ?>" class="w-4 h-4"></i>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($item['titulo']); ?>
                        </a>
                    <?php else: ?>
                        <!-- Dropdown -->
                        <div class="relative group">
                            <button
                                class="flex items-center gap-2 text-sm font-medium text-slate-600 dark:text-slate-300 dark:transition-colors outline-none py-4">
                                <?php if (!empty($item['icone'])): ?>
                                    <i data-lucide="<?php echo htmlspecialchars($item['icone']); ?>" class="w-4 h-4"></i>
                                <?php endif; ?>
                                <span><?php echo htmlspecialchars($item['titulo']); ?></span>
                                <svg class="ml-1 h-4 w-4 transition-transform group-hover:rotate-180" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div
                                class="absolute left-0 mt-0 w-48 rounded-xl shadow-xl bg-white dark:bg-slate-800 border border-slate-100 dark:border-slate-700 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 transform origin-top-left z-50">
                                <div class="py-2">
                                    <?php foreach ($item['submenus'] as $sub): ?>
                                        <a href="<?php echo htmlspecialchars($sub['url']); ?>"
                                            target="<?php echo htmlspecialchars($sub['target'] ?? '_self'); ?>"
                                            class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50 dark:transition-colors">
                                            <?php if (!empty($sub['icone'])): ?>
                                                <i data-lucide="<?php echo htmlspecialchars($sub['icone']); ?>" class="w-3.5 h-3.5"></i>
                                            <?php endif; ?>
                                            <?php echo htmlspecialchars($sub['titulo']); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if ($usuarioNivel): ?>
                    <a href="<?php echo BASE_URL; ?>quick-links"
                        class="text-sm font-medium text-slate-600 dark:text-slate-300 dark:transition-colors"><?php echo __('menu_quick_links'); ?></a>
                <?php endif; ?>

                <?php if ($usuarioNivel === 'admin' || $usuarioNivel === 'editor'): ?>
                    <!-- Admin Dropdown -->
                    <div class="relative group">
                        <button
                            class="flex items-center text-sm font-medium text-slate-600 dark:text-slate-300 dark:transition-colors py-4">
                            <span><?php echo __('menu_management'); ?></span>
                            <svg class="ml-1 h-4 w-4 transition-transform group-hover:rotate-180" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div
                            class="absolute right-0 mt-0 w-64 rounded-2xl shadow-xl bg-white dark:bg-slate-800 border border-slate-100 dark:border-slate-700 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 transform origin-top-right z-50 overflow-y-auto max-h-[calc(100vh-80px)]">
                            <div class="py-2">
                                <a href="<?php echo BASE_URL; ?>admin/dashboard"
                                    class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                    </svg>
                                    <?php echo __('menu_dashboard'); ?>
                                </a>

                                <div class="px-4 py-2 mt-2">
                                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                                        <?php echo __('menu_content'); ?></p>
                                </div>
                                <?php if (temPermissao('artigos')): ?>
                                    <a href="<?php echo BASE_URL; ?>admin/articles"
                                        class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10l4 4v10a2 2 0 01-2 2z" />
                                        </svg>
                                        <?php echo __('menu_manage'); ?>
                                    </a>
                                <?php endif; ?>

                                <?php if (temPermissao('paginas')): ?>
                                    <a href="<?php echo BASE_URL; ?>admin/pages"
                                        class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <?php echo __('menu_pages'); ?>
                                    </a>
                                <?php endif; ?>

                                <?php if (temPermissao('comentarios')): ?>
                                    <a href="<?php echo BASE_URL; ?>admin/comments"
                                        class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                        <i data-lucide="message-square" class="w-4 h-4"></i>
                                        <?php echo __('menu_comments'); ?>
                                    </a>
                                <?php endif; ?>

                                <?php if (temPermissao('menus')): ?>
                                    <a href="<?php echo BASE_URL; ?>admin/menu-manager"
                                        class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M4 6h16M4 12h16M4 18h16" />
                                        </svg>
                                        <?php echo __('menu_manage_menus'); ?>
                                    </a>
                                <?php endif; ?>

                                <div class="px-4 py-2 mt-2">
                                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                                        <?php echo __('menu_forms'); ?></p>
                                </div>
                                <?php if (temPermissao('formularios')): ?>
                                    <a href="<?php echo BASE_URL; ?>admin/forms"
                                        class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                        <i data-lucide="form-input" class="w-4 h-4"></i>
                                        <?php echo __('menu_forms'); ?>
                                    </a>
                                <?php endif; ?>

                                <?php if (temPermissao('respostas')): ?>
                                    <a href="<?php echo BASE_URL; ?>admin/submissions"
                                        class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                        <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                                        <?php echo __('menu_form_submissions'); ?>
                                    </a>
                                <?php endif; ?>

                                <div class="px-4 py-2 mt-2">
                                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                                        <?php echo __('menu_media'); ?></p>
                                </div>
                                <?php if (temPermissao('media')): ?>
                                    <a href="<?php echo BASE_URL; ?>admin/file-manager"
                                        class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h14a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <?php echo __('menu_file_manager'); ?>
                                    </a>
                                <?php endif; ?>

                                <?php if ($usuarioNivel === 'admin' || $usuarioNivel === 'editor'): ?>
                                    <div class="px-4 py-2 mt-2 border-t border-slate-100 dark:border-slate-700">
                                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                                            <?php echo __('menu_system'); ?></p>
                                    </div>
                                    <?php if ($usuarioNivel === 'admin' || temPermissao('usuarios')): ?>
                                        <a href="<?php echo BASE_URL; ?>admin/users"
                                            class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                            </svg>
                                            <?php echo __('menu_users'); ?>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (temPermissao('traducoes')): ?>
                                        <a href="<?php echo BASE_URL; ?>admin/languages"
                                            class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                            <i data-lucide="languages" class="w-4 h-4"></i>
                                            <?php echo __('menu_translations'); ?>
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($usuarioNivel === 'admin'): ?>
                                        <a href="<?php echo BASE_URL; ?>admin/api-logs"
                                            class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                            <i data-lucide="list-ordered" class="w-4 h-4"></i>
                                            <?php echo __('menu_api_logs'); ?>
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>admin/logs"
                                            class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                            <i data-lucide="shield-check" class="w-4 h-4"></i>
                                            <?php echo __('menu_logs'); ?>
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>admin/settings"
                                            class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            <?php echo __('menu_config'); ?>
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>admin/updates"
                                            class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                            <i data-lucide="download-cloud" class="w-4 h-4"></i>
                                            <?php echo __('menu_updates'); ?>
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Actions -->
            <div class="flex items-center gap-2 sm:gap-4">
                <!-- Theme Toggle -->
                <button id="themeToggle"
                    class="p-2 rounded-full text-slate-500 hover:text-zinc-900 dark:text-slate-400 dark:hover:text-white bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition-all focus:outline-none">
                    <svg id="sunIcon" class="w-5 h-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <svg id="moonIcon" class="w-5 h-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                    </svg>
                </button>

                <!-- Language -->
                <form method="GET" class="hidden sm:block">
                    <?php foreach ($_GET as $key => $val) {
                        if ($key != 'lang')
                            echo '<input type="hidden" name="' . htmlspecialchars($key) . '" value="' . htmlspecialchars($val) . '">';
                    } ?>
                    <select name="lang" onchange="this.form.submit()"
                        class="bg-transparent text-sm font-medium text-slate-600 dark:text-slate-300 border-none focus:ring-0 cursor-pointer">
                        <?php foreach ($allIdiomas as $idm): ?>
                            <option value="<?php echo $idm['codigo']; ?>" <?php echo (isset($_SESSION['lang']) && $_SESSION['lang'] == $idm['codigo']) ? 'selected' : ''; ?>>
                                <?php echo strtoupper($idm['codigo']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>

                <?php if ($usuarioNivel): ?>
                    <?php
                    // Busca nome atualizado do banco para garantir que mostra o Nome Completo
                    ensureUserAvatarColumn();
                    $stmtNavUser = $pdo->prepare("SELECT nome, nome_completo, avatar FROM usuarios WHERE id = :id");
                    $stmtNavUser->execute([':id' => $_SESSION['usuario_id']]);
                    $navUserData = $stmtNavUser->fetch(PDO::FETCH_ASSOC);
                    $displayName = $navUserData ? getUserDisplayName($navUserData) : $usuarioNome;
                    ?>
                    <div class="relative group">
                        <button class="flex items-center gap-3 outline-none py-4">
                            <span class="hidden lg:inline text-sm font-bold text-slate-700 dark:text-slate-300">
                                <?php echo htmlspecialchars($displayName); ?>
                            </span>
                            <?php if (!empty($navUserData['avatar'])): ?>
                                <img src="<?php echo htmlspecialchars($navUserData['avatar']); ?>" alt="<?php echo htmlspecialchars($displayName); ?>" class="h-8 w-8 rounded-full object-cover shadow-md ring-2 ring-white dark:ring-zinc-900">
                            <?php else: ?>
                                <div
                                    class="h-8 w-8 rounded-full bg-gradient-to-br from-primary-500 to-primary-600 flex items-center justify-center text-white font-semibold text-sm shadow-md ring-2 ring-white dark:ring-zinc-900">
                                    <?php echo strtoupper(substr($usuarioNome, 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                        </button>
                        <div
                            class="absolute right-0 mt-0 w-48 rounded-xl shadow-xl bg-white dark:bg-slate-800 border border-slate-100 dark:border-slate-700 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50 overflow-hidden">
                            <div class="py-1">
                                <a href="<?php echo BASE_URL; ?>auth/profile"
                                    class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50">
                                    <i data-lucide="user" class="w-4 h-4"></i> <?php echo __('menu_my_account'); ?>
                                </a>
                                <div class="border-t border-slate-100 dark:border-slate-700 my-1"></div>
                                <form method="POST" action="<?php echo BASE_URL; ?>logout" class="w-full">
                                    <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                    <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 border-0 bg-transparent text-left"><?php echo __('menu_logout'); ?></button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <?php if (getConfig('enable_public_registration', '0') == '1'): ?>
                        <a href="<?php echo BASE_URL; ?>register"
                            class="hidden sm:inline-flex items-center justify-center px-4 py-2 border border-transparent text-sm font-medium rounded-full text-white bg-primary-600 shadow-sm hover:shadow-md transition-all">
                            <?php echo __('login_create_account'); ?>
                        </a>
                    <?php endif; ?>
                    <a href="<?php echo BASE_URL; ?>login"
                        class="inline-flex items-center justify-center px-4 py-2 border border-transparent text-sm font-medium rounded-full text-white bg-primary-600 shadow-sm hover:shadow-md transition-all">
                        <?php echo __('menu_login'); ?>
                    </a>
                <?php endif; ?>

                <!-- Mobile Menu Button -->
                <button id="mobileMenuBtn"
                    class="md:hidden p-2 rounded-lg text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path id="mobileMenuIcon" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Menu Panel -->
    <div id="mobileMenu"
        class="hidden md:hidden border-t border-slate-100 dark:border-slate-800 bg-white dark:bg-zinc-900 overflow-y-auto max-h-[calc(100vh-4rem)] overscroll-contain transition-all duration-300">
        <div class="px-4 pt-2 pb-6 space-y-1">

            <!-- Language Selector (Mobile) -->
            <div class="py-2 border-b border-slate-50 dark:border-slate-800 flex items-center justify-between">
                <p class="px-3 text-xs font-bold text-slate-400 uppercase tracking-wider">
                    <?php echo __('menu_language') ?? 'Idioma'; ?></p>
                <form method="GET" class="px-3">
                    <?php foreach ($_GET as $key => $val) {
                        if ($key != 'lang')
                            echo '<input type="hidden" name="' . htmlspecialchars($key) . '" value="' . htmlspecialchars($val) . '">';
                    } ?>
                    <select name="lang" onchange="this.form.submit()"
                        class="bg-transparent text-sm font-bold text-primary-600 dark:text-primary-400 border-none focus:ring-0 cursor-pointer">
                        <?php foreach ($allIdiomas as $idm): ?>
                            <option value="<?php echo $idm['codigo']; ?>" <?php echo (isset($_SESSION['lang']) && $_SESSION['lang'] == $idm['codigo']) ? 'selected' : ''; ?>>
                                <?php echo mb_strtoupper($idm['nome'], 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <a href="<?php echo BASE_URL; ?>"
                class="block px-3 py-2 rounded-lg text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"><?php echo __('menu_home'); ?></a>

            <div class="py-2 border-t border-slate-50 dark:border-slate-800">
                <p class="px-3 text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">
                    <?php echo __('footer_nav'); ?></p>
                <?php foreach ($menuTree as $item): ?>
                    <a href="<?php echo htmlspecialchars($item['url']); ?>"
                        target="<?php echo htmlspecialchars($item['target'] ?? '_self'); ?>"
                        class="flex items-center gap-2 block px-3 py-2 rounded-lg text-base font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                        <?php if (!empty($item['icone'])): ?>
                            <i data-lucide="<?php echo htmlspecialchars($item['icone']); ?>" class="w-5 h-5"></i>
                        <?php endif; ?>
                        <?php echo htmlspecialchars($item['titulo']); ?>
                    </a>
                    <?php if (!empty($item['submenus'])): ?>
                        <?php foreach ($item['submenus'] as $sub): ?>
                            <a href="<?php echo htmlspecialchars($sub['url']); ?>"
                                target="<?php echo htmlspecialchars($sub['target'] ?? '_self'); ?>"
                                class="flex items-center gap-2 block px-6 py-1.5 rounded-lg text-sm font-medium text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800">
                                ↳
                                <?php if (!empty($sub['icone'])): ?>
                                    <i data-lucide="<?php echo htmlspecialchars($sub['icone']); ?>" class="w-3.5 h-3.5"></i>
                                <?php endif; ?>
                                <?php echo htmlspecialchars($sub['titulo']); ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <?php if ($usuarioNivel): ?>
                <div class="py-2 border-t border-slate-50 dark:border-slate-800">
                    <p class="px-3 text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">
                        <?php echo __('menu_my_account'); ?></p>
                    <a href="<?php echo BASE_URL; ?>auth/profile"
                        class="block px-3 py-2 rounded-lg text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"><?php echo __('menu_profile'); ?></a>
                    <a href="<?php echo BASE_URL; ?>quick-links"
                        class="block px-3 py-2 rounded-lg text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"><?php echo __('menu_quick_links'); ?></a>
                </div>
            <?php endif; ?>

            <?php if ($usuarioNivel === 'admin' || $usuarioNivel === 'editor'): ?>
                <div class="py-2 border-t border-slate-50 dark:border-slate-800">
                    <p class="px-3 text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">
                        <?php echo __('menu_management'); ?></p>
                    <a href="<?php echo BASE_URL; ?>admin/dashboard"
                        class="block px-3 py-2 rounded-lg text-base font-medium text-primary-600 dark:text-primary-400 hover:bg-slate-50 dark:hover:bg-slate-800"><?php echo __('menu_dashboard'); ?></a>
                    <a href="<?php echo BASE_URL; ?>admin/menu-manager"
                        class="block px-3 py-2 rounded-lg text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"><?php echo __('menu_manage_menus'); ?></a>
                    <a href="<?php echo BASE_URL; ?>admin/file-manager"
                        class="block px-3 py-2 rounded-lg text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"><?php echo __('menu_file_manager'); ?></a>
                    <a href="<?php echo BASE_URL; ?>admin/articles"
                        class="block px-3 py-2 rounded-lg text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"><?php echo __('menu_manage'); ?></a>
                    <a href="<?php echo BASE_URL; ?>admin/forms"
                        class="block px-3 py-2 rounded-lg text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"><?php echo __('menu_forms'); ?></a>
                    <a href="<?php echo BASE_URL; ?>admin/submissions"
                        class="block px-3 py-2 rounded-lg text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"><?php echo __('menu_form_submissions'); ?></a>
                    <a href="<?php echo BASE_URL; ?>admin/articles/create"
                        class="block px-3 py-2 rounded-lg text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"><?php echo __('menu_new'); ?></a>
                    <a href="<?php echo BASE_URL; ?>admin/users"
                        class="block px-3 py-2 rounded-lg text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"><?php echo __('menu_users'); ?></a>
                    <?php if ($usuarioNivel === 'admin'): ?>
                        <a href="<?php echo BASE_URL; ?>admin/languages"
                            class="block px-3 py-2 rounded-lg text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"><?php echo __('menu_translations'); ?></a>
                        <a href="<?php echo BASE_URL; ?>admin/api-logs"
                            class="block px-3 py-2 rounded-lg text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"><?php echo __('menu_api_logs'); ?></a>
                        <a href="<?php echo BASE_URL; ?>admin/settings"
                            class="block px-3 py-2 rounded-lg text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"><?php echo __('menu_config'); ?></a>
                        <a href="<?php echo BASE_URL; ?>admin/updates"
                            class="block px-3 py-2 rounded-lg text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"><?php echo __('menu_updates'); ?></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($usuarioNivel): ?>
                <div class="pt-4">
                    <form method="POST" action="<?php echo BASE_URL; ?>logout" class="w-full">
                        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                        <button type="submit" class="block w-full text-center px-4 py-2 rounded-lg text-base font-medium text-red-600 bg-red-50 dark:bg-red-900/10 hover:bg-red-100 transition-all border-0"><?php echo __('menu_logout'); ?></button>
                    </form>
                </div>
            <?php else: ?>
                <div class="pt-4 space-y-2">
                    <a href="<?php echo BASE_URL; ?>login"
                        class="block w-full text-center px-4 py-2 rounded-lg text-base font-medium text-white bg-primary-600 transition-all"><?php echo __('menu_login'); ?></a>
                    <?php if (getConfig('enable_public_registration', '0') == '1'): ?>
                        <a href="<?php echo BASE_URL; ?>register"
                            class="block w-full text-center px-4 py-2 rounded-lg text-base font-medium text-white bg-primary-600 transition-all"><?php echo __('login_create_account'); ?></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<script>
    const themeBtn = document.getElementById('themeToggle');
    const sunIcon = document.getElementById('sunIcon');
    const moonIcon = document.getElementById('moonIcon');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileMenu = document.getElementById('mobileMenu');
    const mobileMenuIcon = document.getElementById('mobileMenuIcon');

    function updateIcons() {
        if (document.documentElement.classList.contains('dark')) {
            sunIcon.classList.remove('hidden');
            moonIcon.classList.add('hidden');
        } else {
            moonIcon.classList.remove('hidden');
            sunIcon.classList.add('hidden');
        }
    }

    updateIcons();
    lucide.createIcons();

    themeBtn.addEventListener('click', () => {
        if (document.documentElement.classList.contains('dark')) {
            document.documentElement.classList.remove('dark');
            localStorage.theme = 'light';
        } else {
            document.documentElement.classList.add('dark');
            localStorage.theme = 'dark';
        }
        updateIcons();
    });

    mobileMenuBtn.addEventListener('click', () => {
        mobileMenu.classList.toggle('hidden');
        if (mobileMenu.classList.contains('hidden')) {
            mobileMenuIcon.setAttribute('d', 'M4 6h16M4 12h16M4 18h16');
        } else {
            mobileMenuIcon.setAttribute('d', 'M6 18L18 6M6 6l12 12');
        }
    });
</script>

