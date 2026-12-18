<?php
require_once '../includes/auth.php';
exigirPermissao('formularios');
require_once '../config/db.php';
require_once '../includes/functions.php';

$msg = '';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nova_categoria'])) {
    verificarCsrfToken($_POST['csrf_token'] ?? '');
    $nome = trim($_POST['nome']);
    $base_slug = slugify($nome);
    $slug = $base_slug;
    
    if (!empty($nome)) {
        try {
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM form_categories WHERE slug = :slug");
            $stmtCheck->execute([':slug' => $slug]);
            
            $i = 1;
            while ($stmtCheck->fetchColumn() > 0) {
                $slug = $base_slug . '-' . $i;
                $stmtCheck->execute([':slug' => $slug]);
                $i++;
            }

            $stmt = $pdo->prepare("INSERT INTO form_categories (name, slug) VALUES (:name, :slug)");
            $stmt->execute([':name' => $nome, ':slug' => $slug]);
            registrarLog('FORM CATEGORY CREATED', "Category: $nome");
            $msg = __('form_category_msg_success');
        } catch (Exception $e) {
            $erro = __('cat_msg_error');
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    verificarCsrfToken($_POST['csrf_token'] ?? '');
    $id = (int) $_POST['delete'];
    $stmtName = $pdo->prepare("SELECT name FROM form_categories WHERE id = :id");
    $stmtName->execute([':id' => $id]);
    $nome = $stmtName->fetchColumn();

    $stmt = $pdo->prepare("DELETE FROM form_categories WHERE id = :id");
    $stmt->execute([':id' => $id]);

    if ($nome) {
        registrarLog('FORM CATEGORY DELETED', "Category: $nome");
    }

    header("Location: form_categories.php");
    exit;
}

$categorias = $pdo->query("SELECT * FROM form_categories ORDER BY name ASC")->fetchAll();
$siteName = getConfig('site_name', 'Evo KB');
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('menu_form_categories'); ?> - <?php echo htmlspecialchars($siteName); ?></title>
    <link href="<?php echo BASE_URL; ?>assets/style.css" rel="stylesheet">
    <script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/lucide/lucide.min.js"></script>
</head>

<body class="bg-slate-50 dark:bg-zinc-950 text-zinc-900 dark:text-slate-100 transition-colors duration-300">
    <?php include '../includes/navbar.php'; ?>
    <main class="w-full px-4 py-8 sm:py-12">
        <div class="mb-8 sm:mb-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl sm:text-4xl font-black tracking-tight text-zinc-900 dark:text-white uppercase italic">
                    <?php echo __('menu_form_categories'); ?></h1>
            </div>
        </div>

        <?php if ($msg): ?>
            <div class="mb-8 p-4 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 rounded-2xl border border-emerald-500/20 font-medium flex items-center gap-3">
                <i data-lucide="check-circle" class="w-5 h-5"></i>
                <?php echo $msg; ?>
            </div>
        <?php endif; ?>

        <?php if ($erro): ?>
            <div class="mb-8 p-4 bg-rose-500/10 text-rose-600 dark:text-rose-400 rounded-2xl border border-rose-500/20 font-medium flex items-center gap-3">
                <i data-lucide="alert-circle" class="w-5 h-5"></i>
                <?php echo $erro; ?>
            </div>
        <?php endif; ?>

        <div class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 p-6 sm:p-8 mb-8 sm:mb-10">
            <form method="POST" class="flex flex-col sm:flex-row gap-4 sm:items-end">
                <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                <input type="hidden" name="nova_categoria" value="1">
                <div class="flex-1 w-full">
                    <label
                        class="block text-[10px] font-black uppercase text-slate-400 mb-2 tracking-widest px-1"><?php echo __('list_category'); ?></label>
                    <input type="text" name="nome" required
                        class="w-full px-5 py-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-zinc-950 outline-none focus:ring-2 focus:ring-primary-500 transition-all font-medium text-slate-700 dark:text-slate-200">
                </div>
                <button type="submit"
                    class="w-full sm:w-auto px-10 py-4 bg-primary-600 text-white font-black rounded-2xl shadow-xl shadow-primary-500/20 active:scale-95 transition-all uppercase text-[11px] tracking-widest flex items-center justify-center gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <?php echo __('btn_create'); ?>
                </button>
            </form>
        </div>

        <!-- Mobile List (Cards) -->
        <div class="grid grid-cols-1 gap-4 sm:hidden mb-8">
            <?php foreach ($categorias as $c): ?>
                <div class="bg-white dark:bg-zinc-900 p-5 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 flex items-center justify-between group transition-all">
                    <div class="flex flex-col">
                        <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest mb-1">Título</span>
                        <span class="font-bold text-slate-800 dark:text-slate-200"><?php echo htmlspecialchars($c['name']); ?></span>
                    </div>
                    <form method="POST" class="inline" onsubmit="return confirm('<?php echo __('confirm_delete'); ?>');">
                        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                        <input type="hidden" name="delete" value="<?php echo (int) $c['id']; ?>">
                        <button type="submit"
                            class="p-4 text-slate-400 hover:text-rose-600 bg-slate-50 dark:bg-slate-800/50 rounded-2xl transition-all active:scale-90">
                            <i data-lucide="trash-2" class="w-5 h-5"></i>
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Desktop Table -->
        <div class="hidden sm:block bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800">
                    <tr>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <?php echo __('list_title'); ?></th>
                        <th
                            class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400 text-right">
                            <?php echo __('list_actions'); ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <?php foreach ($categorias as $c): ?>
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                            <td class="px-8 py-5 font-bold text-sm text-slate-700 dark:text-slate-200"><?php echo htmlspecialchars($c['name']); ?></td>
                            <td class="px-8 py-5 text-right">
                                <form method="POST" class="inline" onsubmit="return confirm('<?php echo __('confirm_delete'); ?>');">
                                    <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                    <input type="hidden" name="delete" value="<?php echo (int) $c['id']; ?>">
                                    <button type="submit"
                                        class="p-2 text-slate-400 hover:text-rose-600 inline-block transition-colors"><i
                                            data-lucide="trash-2" class="w-4 h-4"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
    <script>lucide.createIcons();</script>
</body>

</html>

