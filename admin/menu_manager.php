<?php
require_once '../includes/auth.php';
exigirPermissao('menus');
require_once '../config/db.php';
require_once '../includes/functions.php';

// 1. Adicionar Item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    verificarCsrfToken($_POST['csrf_token'] ?? '');
    $titulo = trim($_POST['titulo']);
    $url = trim($_POST['url']);
    $posicao = $_POST['posicao'];
    $parent_id = !empty($_POST['parent_id']) ? (int) $_POST['parent_id'] : null;
    $target = $_POST['target'] ?? '_self';

    if (!empty($titulo) && !empty($url)) {
        $stmt = $pdo->prepare("INSERT INTO menus (titulo, url, posicao, parent_id, target, ordem) VALUES (:t, :u, :p, :pid, :tg, (SELECT IFNULL(MAX(ordem), 0) + 1 FROM menus m2 WHERE m2.posicao = :p2 AND IFNULL(m2.parent_id, 0) = IFNULL(:pid2, 0)))");
        $stmt->execute([
            ':t' => $titulo,
            ':u' => $url,
            ':p' => $posicao,
            ':pid' => $parent_id,
            ':tg' => $target,
            ':p2' => $posicao,
            ':pid2' => $parent_id
        ]);
        header("Location: " . BASE_URL . "admin/menu-manager");
        exit;
    }
}

// 2. Excluir Item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    verificarCsrfToken($_POST['csrf_token'] ?? '');
    $id = (int) $_POST['delete'];
    $pdo->prepare("DELETE FROM menus WHERE id = :id1 OR parent_id = :id2")->execute([':id1' => $id, ':id2' => $id]);
    header("Location: " . BASE_URL . "admin/menu-manager");
    exit;
}

// Buscar Menus Raiz
$headerMenus = $pdo->query("SELECT * FROM menus WHERE posicao = 'header' AND parent_id IS NULL ORDER BY ordem ASC")->fetchAll(PDO::FETCH_ASSOC);
$footerMenus = $pdo->query("SELECT * FROM menus WHERE posicao = 'footer' AND parent_id IS NULL ORDER BY ordem ASC")->fetchAll(PDO::FETCH_ASSOC);

// Buscar TODOS os submenus separadamente para organizar na renderização
$stmtSubs = $pdo->query("SELECT * FROM menus WHERE parent_id IS NOT NULL ORDER BY ordem ASC");
$submenusRaw = $stmtSubs->fetchAll(PDO::FETCH_ASSOC);
$submenus = [];
foreach ($submenusRaw as $s) {
    $submenus[$s['parent_id']][] = $s;
}

$paginas = $pdo->query("SELECT id, titulo, slug FROM paginas WHERE ativa = 1 ORDER BY titulo ASC")->fetchAll(PDO::FETCH_ASSOC);
$siteName = getConfig('site_name', 'Evo KB');
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Designer - <?php echo htmlspecialchars($siteName); ?></title>
    <link href="<?php echo BASE_URL; ?>assets/style.css" rel="stylesheet">
    <script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/lucide/lucide.min.js"></script>
    <script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/sortablejs/Sortable.min.js"></script>
    <link href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/css/app.css" rel="stylesheet">
    <style>
        .sortable-ghost {
            opacity: 0.3;
            background-color: var(--primary-color, #3b82f6);
            border: 2px dashed var(--primary-color, #2563eb);
            border-radius: 1rem;
        }

        .drag-handle {
            cursor: grab;
        }

        .drag-handle:active {
            cursor: grabbing;
        }

        .submenu-list {
            min-height: 20px;
            padding: 10px;
            border: 1px dashed transparent;
            transition: all 0.3s;
            border-radius: 1rem;
        }

        .submenu-list:hover,
        .submenu-list.dragging-over {
            border-color: var(--primary-color, #3b82f6);
            background: rgb(var(--primary-rgb, 59 130 246) / 0.05);
        }

        .submenu-list:empty::after {
            content: '<?php echo __('menu_designer_drag_hint'); ?>';
            font-size: 10px;
            color: #94a3b8;
            text-transform: uppercase;
            font-weight: 900;
            display: block;
            text-align: center;
        }
    </style>
</head>

<body class="bg-slate-50 dark:bg-zinc-950 text-zinc-900 dark:text-slate-100 transition-colors duration-300">
    <?php include '../includes/navbar.php'; ?>

    <main class="w-full px-4 py-8 sm:py-12">
        <!-- Page Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-8 sm:mb-12">
            <div>
                <h1 class="text-3xl sm:text-4xl font-black tracking-tighter uppercase italic text-zinc-900 dark:text-white">
                    <?php echo __("menu_designer_title"); ?></h1>
                <p class="text-slate-500 dark:text-slate-400 mt-1 italic text-sm">
                    <?php echo __("menu_designer_drag_hint"); ?></p>
            </div>
            <div id="save-status"
                class="hidden px-6 py-2 bg-emerald-500 text-white rounded-full text-[10px] font-black uppercase tracking-widest animate-pulse shadow-lg shadow-emerald-500/20 text-center">
                <?php echo __("menu_designer_sync"); ?>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">

            <!-- Painel Lateral -->
            <div class="lg:col-span-1 space-y-6 sm:space-y-8 order-2 lg:order-1">
                <div
                    class="bg-white dark:bg-zinc-900 p-6 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30">
                    <h3 class="font-black text-xs uppercase tracking-widest text-slate-400 mb-6 italic">
                        <?php echo __("menu_designer_new_link"); ?></h3>
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                        <input type="text" name="titulo"
                            placeholder="<?php echo __("menu_designer_name_placeholder"); ?>" required
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white outline-none text-sm placeholder:text-slate-500 focus:ring-2 focus:ring-primary-500 transition-all">
                        <input type="text" name="url" placeholder="<?php echo __("menu_designer_url_placeholder"); ?>"
                            required
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white outline-none text-sm placeholder:text-slate-500 focus:ring-2 focus:ring-primary-500 transition-all">
                        <select name="posicao" onchange="updateParentSelect(this.value)"
                            class="w-full px-3 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white text-xs outline-none focus:ring-2 focus:ring-primary-500 transition-all">
                            <option value="header"><?php echo __("menu_designer_pos_header"); ?></option>
                            <option value="footer"><?php echo __("menu_designer_pos_footer"); ?></option>
                        </select>
                        <div id="parent_id_container">
                            <label
                                class="text-[10px] font-black uppercase text-slate-400 ml-1 mb-1 block"><?php echo __("menu_designer_parent_label"); ?></label>
                            <select name="parent_id" id="parent_id_select"
                                class="w-full px-3 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white text-xs outline-none focus:ring-2 focus:ring-primary-500 transition-all">
                                <option value=""><?php echo __("menu_designer_main_level"); ?></option>
                                <?php foreach ($headerMenus as $hm): ?>
                                    <option value="<?php echo $hm['id']; ?>" class="header-opt">
                                        <?php echo htmlspecialchars($hm['titulo']); ?></option> <?php endforeach; ?>
                                <?php foreach ($footerMenus as $fm): ?>
                                    <option value="<?php echo $fm['id']; ?>" class="footer-opt hidden">
                                        <?php echo htmlspecialchars($fm['titulo']); ?></option> <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit"
                            class="w-full py-4 bg-primary-600 text-white font-black rounded-xl text-[11px] uppercase tracking-widest shadow-lg shadow-primary-500/20 transition-all active:scale-95"><?php echo __("menu_designer_add_btn"); ?></button>
                    </form>
                </div>

                <div
                    class="bg-white dark:bg-zinc-900 p-6 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30">
                    <h3 class="font-black text-xs uppercase tracking-widest text-slate-400 mb-6 italic">
                        <?php echo __("menu_designer_pages_title"); ?></h3>
                    <div id="pages-list" class="space-y-2 max-h-96 overflow-y-auto pr-2 custom-scrollbar">
                        <?php foreach ($paginas as $p): ?>
                            <div class="page-item flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700"
                                data-titulo="<?php echo htmlspecialchars($p['titulo']); ?>"
                                data-url="<?php echo BASE_URL; ?>page/<?php echo $p['slug']; ?>">
                                <span
                                    class="text-xs font-bold truncate text-slate-700 dark:text-slate-300"><?php echo htmlspecialchars($p['titulo']); ?></span>
                                <div class="drag-handle p-1 transition-colors"><i data-lucide="grip-horizontal"
                                        class="w-4 h-4 text-slate-300"></i></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Estrutura Principal -->
            <div class="lg:col-span-3 space-y-10 sm:space-y-12 order-1 lg:order-2">

                <!-- Navbar -->
                <div class="space-y-6">
                    <h3 class="font-black text-xs uppercase tracking-[0.2em] text-primary-600 flex items-center gap-3">
                        <span class="w-8 h-px bg-primary-600"></span> <?php echo __("menu_designer_header_nav"); ?>
                    </h3>
                    <div id="header-list" class="space-y-4 min-h-[100px]" data-posicao="header">
                        <?php foreach ($headerMenus as $hm): ?>
                            <div class="menu-group" data-id="<?php echo $hm['id']; ?>">
                                <div
                                    class="flex items-center justify-between p-4 bg-white dark:bg-zinc-900 rounded-2xl border border-slate-200 dark:border-slate-800 group shadow-sm">
                                    <div class="flex items-center gap-4">
                                        <div
                                            class="drag-handle p-2 text-slate-300 transition-colors">
                                            <i data-lucide="grip-vertical" class="w-5 h-5"></i></div>
                                        <span
                                            class="font-black text-sm uppercase text-slate-700 dark:text-slate-200"><?php echo htmlspecialchars($hm['titulo']); ?></span>
                                    </div>
                                    <form method="POST" class="inline"
                                        onsubmit="return confirm('<?php echo __('menu_designer_confirm_delete'); ?>')">
                                        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                        <input type="hidden" name="delete" value="<?php echo (int) $hm['id']; ?>">
                                        <button type="submit"
                                            class="p-2 text-slate-300 hover:text-rose-600 transition-colors"><i
                                                data-lucide="trash-2" class="w-4 h-4"></i></button>
                                    </form>
                                </div>

                                <!-- Área de Submenu -->
                                <div class="submenu-list ml-8 sm:ml-14 mt-2 space-y-2 border-l-2 border-slate-100 dark:border-slate-800 pl-4"
                                    data-parent="<?php echo $hm['id']; ?>" data-posicao="header">
                                    <?php if (isset($submenus[$hm['id']])):
                                        foreach ($submenus[$hm['id']] as $sub): ?>
                                            <div data-id="<?php echo $sub['id']; ?>"
                                                class="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-100 dark:border-slate-800 group shadow-sm">
                                                <div class="flex items-center gap-3">
                                                    <div class="drag-handle p-1 text-slate-300 transition-colors"><i data-lucide="grip-vertical"
                                                            class="w-4 h-4"></i></div>
                                                    <span
                                                        class="text-sm font-bold text-slate-600 dark:text-slate-400"><?php echo htmlspecialchars($sub['titulo']); ?></span>
                                                </div>
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                                    <input type="hidden" name="delete" value="<?php echo (int) $sub['id']; ?>">
                                                    <button type="submit"
                                                        class="p-1.5 text-slate-300 hover:text-rose-500"><i data-lucide="x"
                                                            class="w-4 h-4"></i></button>
                                                </form>
                                            </div>
                                        <?php endforeach; endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Footer -->
                <div class="space-y-6">
                    <h3 class="font-black text-xs uppercase tracking-[0.2em] text-primary-600 flex items-center gap-3">
                        <span class="w-8 h-px bg-primary-600"></span> <?php echo __("menu_designer_footer_nav"); ?>
                    </h3>
                    <div id="footer-list" class="space-y-4 min-h-[100px]" data-posicao="footer">
                        <?php foreach ($footerMenus as $fm): ?>
                            <div class="menu-group" data-id="<?php echo $fm['id']; ?>">
                                <div
                                    class="flex items-center justify-between p-4 bg-white dark:bg-zinc-900 rounded-2xl border border-slate-200 dark:border-slate-800 group shadow-sm">
                                    <div class="flex items-center gap-4">
                                        <div class="drag-handle p-2 text-slate-300 transition-colors">
                                            <i data-lucide="grip-vertical" class="w-5 h-5"></i></div>
                                        <span
                                            class="font-black text-sm uppercase text-slate-700 dark:text-slate-200"><?php echo htmlspecialchars($fm['titulo']); ?></span>
                                    </div>
                                    <form method="POST" class="inline"
                                        onsubmit="return confirm('<?php echo __('menu_designer_confirm_delete'); ?>')">
                                        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                        <input type="hidden" name="delete" value="<?php echo (int) $fm['id']; ?>">
                                        <button type="submit"
                                            class="p-2 text-slate-300 hover:text-rose-600 transition-colors"><i
                                                data-lucide="trash-2" class="w-4 h-4"></i></button>
                                    </form>
                                </div>

                                <!-- Área de Submenu Footer -->
                                <div class="submenu-list ml-8 sm:ml-14 mt-2 space-y-2 border-l-2 border-slate-100 dark:border-slate-800 pl-4"
                                    data-parent="<?php echo $fm['id']; ?>" data-posicao="footer">
                                    <?php if (isset($submenus[$fm['id']])):
                                        foreach ($submenus[$fm['id']] as $sub): ?>
                                            <div data-id="<?php echo $sub['id']; ?>"
                                                class="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-100 dark:border-slate-800 group shadow-sm">
                                                <div class="flex items-center gap-3">
                                                    <div class="drag-handle p-1 text-slate-300 transition-colors"><i data-lucide="grip-vertical"
                                                            class="w-4 h-4"></i></div>
                                                    <span
                                                        class="text-sm font-bold text-slate-600 dark:text-slate-400"><?php echo htmlspecialchars($sub['titulo']); ?></span>
                                                </div>
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                                    <input type="hidden" name="delete" value="<?php echo (int) $sub['id']; ?>">
                                                    <button type="submit"
                                                        class="p-1.5 text-slate-300 hover:text-rose-500"><i data-lucide="x"
                                                            class="w-4 h-4"></i></button>
                                                </form>
                                            </div>
                                        <?php endforeach; endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        </div>
    </main>
    </main>

    <script>
        lucide.createIcons();

        function updateParentSelect(posicao) {
            const container = document.getElementById('parent_id_container');
            const opts = document.querySelectorAll('#parent_id_select option');
            opts.forEach(opt => {
                if (opt.value === "") return;
                if (posicao === 'header' && opt.classList.contains('header-opt')) opt.classList.remove('hidden');
                else if (posicao === 'footer' && opt.classList.contains('footer-opt')) opt.classList.remove('hidden');
                else opt.classList.add('hidden');
            });
            document.getElementById('parent_id_select').value = "";
        }

        async function handleAjaxAdd(titulo, url, posicao, parentId = null) {
            showStatus(true);
            const response = await fetch('<?php echo BASE_URL; ?>api/menus/reorder', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'add',
                    csrf_token: '<?php echo gerarCsrfToken(); ?>',
                    titulo: titulo,
                    url: url,
                    posicao: posicao,
                    parent_id: parentId || ''
                })
            });
            if (response.ok) window.location.reload();
        }

        function showStatus(show) {
            const el = document.getElementById('save-status');
            if (show) el.classList.remove('hidden');
            else el.classList.add('hidden');
        }

        function initSortable(el) {
            Sortable.create(el, {
                group: 'nested',
                handle: '.drag-handle',
                animation: 150,
                fallbackOnBody: true,
                swapThreshold: 0.65,
                ghostClass: 'sortable-ghost',
                onAdd: function (evt) {
                    const item = evt.item;
                    const targetList = evt.to;

                    if (item.classList.contains('page-item')) {
                        handleAjaxAdd(item.dataset.titulo, item.dataset.url, targetList.dataset.posicao, targetList.dataset.parent);
                    } else {
                        const id = item.dataset.id;
                        const newParent = targetList.dataset.parent || '';
                        const newPos = targetList.dataset.posicao;

                        showStatus(true);
                        fetch('<?php echo BASE_URL; ?>api/menus/reorder', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id: id, parent_id: newParent, posicao: newPos, csrf_token: '<?php echo gerarCsrfToken(); ?>' })
                        }).then(() => window.location.reload());
                    }
                },
                onEnd: function (evt) {
                    if (evt.from === evt.to) {
                        const ids = Array.from(evt.to.children).map(child => child.dataset.id).filter(id => id);
                        if (ids.length > 0) {
                            showStatus(true);
                            fetch('<?php echo BASE_URL; ?>api/menus/reorder', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ order: ids, csrf_token: '<?php echo gerarCsrfToken(); ?>' })
                            }).then(() => setTimeout(() => showStatus(false), 1000));
                        }
                    }
                }
            });
        }

        Sortable.create(document.getElementById('pages-list'), {
            group: { name: 'nested', pull: 'clone', put: false },
            sort: false,
            animation: 150
        });

        initSortable(document.getElementById('header-list'));
        initSortable(document.getElementById('footer-list'));
        document.querySelectorAll('.submenu-list').forEach(list => initSortable(list));
    </script>
</body>

</html>

