<?php
require_once '../includes/auth.php';
exigirPermissao('comentarios');
require_once '../config/db.php';
require_once '../includes/functions.php';

$pagina = max(1, (int) ($_GET['page'] ?? 1));
$porPagina = 15;
$offset = ($pagina - 1) * $porPagina;

$stmtCount = $pdo->query("SELECT COUNT(*) FROM comentarios");
$totalComentarios = $stmtCount->fetchColumn();
$totalPaginas = ceil($totalComentarios / $porPagina);

// Buscar comentários com dados do usuário e do artigo
$stmt = $pdo->prepare("
    SELECT c.*, u.nome as usuario_nome, u.nome_completo, u.nivel as usuario_nivel, a.titulo as artigo_titulo, a.slug as artigo_slug 
    FROM comentarios c 
    JOIN usuarios u ON c.usuario_id = u.id 
    JOIN artigos a ON c.artigo_id = a.id 
    ORDER BY c.data_comentario DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$comentarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

$siteName = getConfig('site_name', 'Evo KB');
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Comentários - <?php echo htmlspecialchars($siteName); ?></title>
    <link href="<?php echo BASE_URL; ?>assets/style.css" rel="stylesheet">
    <script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/lucide/lucide.min.js"></script>
    <script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/jquery/jquery.min.js"></script>
    <link href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/css/app.css" rel="stylesheet">
    <script>
        window.tailwind = window.tailwind || {}; window.tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: { 50: '#eff6ff', 100: '#dbeafe', 200: '#bfdbfe', 300: '#93c5fd', 400: '#60a5fa', 500: '#3b82f6', 600: '#2563eb', 700: '#1d4ed8', 800: '#1e40af', 900: '#1e3a8a', 950: '#172554' }
                    }
                }
            }
        }
    </script>
</head>

<body class="min-h-screen bg-slate-50 dark:bg-zinc-950 text-zinc-900 dark:text-slate-100 transition-colors duration-300">
    <?php include '../includes/navbar.php'; ?>

    <main class="w-full px-4 py-8 md:py-12">
        <div class="mb-8 md:mb-10">
            <h1 class="text-3xl md:text-4xl font-black tracking-tighter uppercase italic text-zinc-900 dark:text-white">
                <?php echo __('menu_comments'); ?></h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 italic"><?php echo __('comm_list_subtitle'); ?></p>
        </div>

        <div
            class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 overflow-hidden">
            
            <!-- Mobile List (Cards) -->
            <div class="grid grid-cols-1 divide-y divide-slate-100 dark:divide-slate-800 sm:hidden">
                <?php if (empty($comentarios)): ?>
                    <div class="px-6 py-12 text-center text-slate-500 italic text-sm">
                        <?php echo __('comm_empty'); ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($comentarios as $c): ?>
                        <div class="p-6 space-y-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-2xl bg-primary-500/10 text-primary-600 flex items-center justify-center font-black text-sm">
                                        <?php echo strtoupper(substr($c['usuario_nome'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-zinc-900 dark:text-white"><?php echo htmlspecialchars($c['nome_completo'] ?: $c['usuario_nome']); ?></h3>
                                        <p class="text-[10px] font-black uppercase text-slate-400 tracking-widest"><?php echo formatarData($c['data_comentario'], true); ?></p>
                                    </div>
                                </div>
                                <span class="text-[9px] font-black uppercase px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">
                                    <?php echo __('level_' . $c['usuario_nivel']); ?>
                                </span>
                            </div>

                            <div class="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-2xl">
                                <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed italic">
                                    "<?php echo htmlspecialchars($c['comentario']); ?>"
                                </p>
                            </div>

                            <div class="flex items-center justify-between pt-2">
                                <div class="flex-1 min-w-0 pr-4">
                                    <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest block mb-1">Artigo</span>
                                    <a href="<?php echo BASE_URL; ?>article/<?php echo $c['artigo_slug']; ?>#comment-<?php echo $c['id']; ?>"
                                        target="_blank" class="text-xs font-bold text-primary-600 truncate flex items-center gap-1">
                                        <?php echo htmlspecialchars($c['artigo_titulo']); ?>
                                        <i data-lucide="external-link" class="w-3 h-3 shrink-0"></i>
                                    </a>
                                </div>
                                <div class="flex gap-2 shrink-0">
                                    <a href="<?php echo BASE_URL; ?>article/<?php echo $c['artigo_slug']; ?>#comment-form"
                                        class="p-3 bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-emerald-600 rounded-xl transition-all">
                                        <i data-lucide="reply" class="w-5 h-5"></i>
                                    </a>
                                    <?php
                                    $podeExcluir = ($_SESSION['usuario_nivel'] === 'admin' || $c['usuario_nivel'] === 'usuario');
                                    if ($podeExcluir): ?>
                                        <button onclick="deleteComment(<?php echo $c['id']; ?>)"
                                            class="p-3 bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-rose-600 rounded-xl transition-all">
                                            <i data-lucide="trash-2" class="w-5 h-5"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Desktop Table -->
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800">
                            <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                <?php echo __('comm_header_user'); ?></th>
                            <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                <?php echo __('comm_header_comment'); ?></th>
                            <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                <?php echo __('comm_header_article'); ?></th>
                            <th
                                class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400 text-right">
                                <?php echo __('list_actions'); ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php if (empty($comentarios)): ?>
                            <tr>
                                <td colspan="4" class="px-8 py-12 text-center text-slate-500 italic text-sm">
                                    <?php echo __('comm_empty'); ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($comentarios as $c): ?>
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors group">
                                    <td class="px-8 py-5">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="w-8 h-8 rounded-lg bg-primary-500/10 text-primary-600 flex items-center justify-center font-black text-xs">
                                                <?php echo strtoupper(substr($c['usuario_nome'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <p class="text-sm font-bold text-slate-700 dark:text-slate-200">
                                                    <?php echo htmlspecialchars($c['nome_completo'] ?: $c['usuario_nome']); ?></p>
                                                <p class="text-[10px] text-slate-400 font-medium uppercase tracking-tighter">
                                                    <?php echo formatarData($c['data_comentario'], true); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-8 py-5">
                                        <div class="text-sm text-slate-600 dark:text-slate-300 max-w-md line-clamp-2">
                                            <?php echo htmlspecialchars($c['comentario']); ?>
                                        </div>
                                    </td>
                                    <td class="px-8 py-5">
                                        <a href="<?php echo BASE_URL; ?>article/<?php echo $c['artigo_slug']; ?>#comment-<?php echo $c['id']; ?>"
                                            target="_blank"
                                            class="text-xs font-bold text-primary-600 hover:underline flex items-center gap-1">
                                            <?php echo htmlspecialchars($c['artigo_titulo']); ?>
                                            <i data-lucide="external-link" class="w-3 h-3"></i>
                                        </a>
                                    </td>
                                    <td class="px-8 py-5 text-right">
                                        <div class="flex justify-end gap-2">
                                            <a href="<?php echo BASE_URL; ?>article/<?php echo $c['artigo_slug']; ?>#comment-form"
                                                class="p-2 text-slate-400 hover:text-emerald-600"
                                                title="<?php echo __('comm_btn_reply'); ?>">
                                                <i data-lucide="reply" class="w-4 h-4"></i>
                                            </a>
                                            <?php
                                            $podeExcluir = ($_SESSION['usuario_nivel'] === 'admin' || $c['usuario_nivel'] === 'usuario');
                                            if ($podeExcluir): ?>
                                                <button onclick="deleteComment(<?php echo $c['id']; ?>)"
                                                    class="p-2 text-slate-400 hover:text-rose-600"
                                                    title="<?php echo __('btn_delete'); ?>">
                                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            <?php else: ?>
                                                <span class="p-2 text-slate-200 dark:text-slate-800"
                                                    title="<?php echo __('form_level_protected'); ?>">
                                                    <i data-lucide="lock" class="w-4 h-4"></i>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Paginação Inteligente -->
        <?php if ($totalPaginas > 1): ?>
            <nav class="mt-10 flex justify-center">
                <ul class="flex items-center gap-2">
                    <?php
                    $range = 2;
                    if ($pagina > 1): ?>
                        <li><a class="w-10 h-10 flex items-center justify-center rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-slate-800 text-slate-400 transition-all shadow-sm"
                                href="?page=<?php echo $pagina - 1; ?>"><i data-lucide="chevron-left" class="w-4 h-4"></i></a>
                        </li>
                    <?php endif; ?>

                    <?php
                    for ($i = 1; $i <= $totalPaginas; $i++) {
                        if ($i == 1 || $i == $totalPaginas || ($i >= $pagina - $range && $i <= $pagina + $range)) {
                            echo "<li><a class='w-10 h-10 flex items-center justify-center rounded-xl text-sm font-black transition-all " .
                                ($pagina == $i ? 'bg-primary-600 text-white shadow-lg shadow-primary-500/30' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-slate-800 text-slate-500 hover:border-primary-500') .
                                "' href='?page=$i'>$i</a></li>";
                        } elseif ($i == $pagina - $range - 1 || $i == $pagina + $range + 1) {
                            echo "<li class='text-slate-400 px-1'>...</li>";
                        }
                    }
                    ?>

                    <?php if ($pagina < $totalPaginas): ?>
                        <li><a class="w-10 h-10 flex items-center justify-center rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-slate-800 text-slate-400 transition-all shadow-sm"
                                href="?page=<?php echo $pagina + 1; ?>"><i data-lucide="chevron-right" class="w-4 h-4"></i></a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </main>

    <script>
        lucide.createIcons();

        function deleteComment(id) {
            if (!confirm("<?php echo __('view_comment_delete_confirm'); ?>")) return;

            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('comment_id', id);
            formData.append('csrf_token', '<?php echo gerarCsrfToken(); ?>');

            fetch('<?php echo BASE_URL; ?>api/comments/delete', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                })
                .catch(err => alert('Erro ao excluir comentário.'));
        }
    </script>
</body>

</html>

