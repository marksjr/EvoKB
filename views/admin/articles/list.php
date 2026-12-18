<?php
$search = $search ?? '';
$status_filter = $status_filter ?? '';
$categoria_filter = $categoria_filter ?? '';
$total = $total ?? count($artigos);
$categorias = $categorias ?? [];

$buildUrl = function($params = []) use ($search, $status_filter, $categoria_filter, $pagina) {
    $defaults = ['q' => $search, 'status' => $status_filter, 'categoria' => $categoria_filter, 'page' => $pagina];
    $merged = array_filter(array_merge($defaults, $params), fn($v) => $v !== '' && $v !== 0);
    return BASE_URL . 'admin/articles' . ($merged ? '?' . http_build_query($merged) : '');
};
?>
<div class="w-full px-4 sm:px-6 lg:px-8 py-12">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6 mb-10">
        <div>
            <h1 class="text-4xl font-black text-zinc-900 dark:text-white tracking-tighter uppercase italic">
                <?php echo __('menu_manage'); ?>
            </h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1"><?php echo $total; ?> <?php echo __('articles_count'); ?></p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <?php if (($_SESSION['usuario_nivel'] ?? '') === 'admin'): ?>
                <a href="<?php echo BASE_URL; ?>admin/articles/reviews"
                    class="inline-flex items-center px-5 py-3 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 rounded-xl text-sm font-black shadow-sm hover:bg-amber-100 dark:hover:bg-amber-900/40 transition-all">
                    <i data-lucide="clipboard-check" class="w-4 h-4 mr-2"></i>
                    Aprovações
                </a>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>admin/categories"
                class="inline-flex items-center px-6 py-3 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-sm font-black shadow-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition-all">
                <i data-lucide="folder" class="w-4 h-4 mr-2"></i>
                <?php echo __('menu_categories'); ?>
            </a>
            <a href="<?php echo BASE_URL; ?>admin/articles/create"
                class="inline-flex items-center px-6 py-3 bg-primary-600 text-white rounded-xl text-sm font-black shadow-lg shadow-primary-500/20 transition-all">
                <i data-lucide="plus" class="w-4 h-4 mr-2"></i>
                <?php echo __('menu_new'); ?>
            </a>
        </div>
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <div
            class="mb-6 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-100 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 flex items-center shadow-sm">
            <i data-lucide="check-circle" class="w-5 h-5 mr-3 flex-shrink-0"></i>
            <span class="text-sm font-bold">Operação realizada com sucesso!</span>
        </div>
    <?php endif; ?>

    <!-- Search & Filter Bar -->
    <form method="GET" action="<?php echo BASE_URL; ?>admin/articles" class="mb-6">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>"
                    placeholder="<?php echo __('articles_search_placeholder'); ?>"
                    class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-zinc-900 dark:text-white placeholder-slate-400 outline-none focus:ring-2 focus:ring-primary-500 transition-all">
            </div>
            <select name="status" onchange="this.form.submit()"
                class="px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 min-w-[150px]">
                <option value=""><?php echo __('articles_filter_all_status'); ?></option>
                <option value="publicado" <?php echo $status_filter === 'publicado' ? 'selected' : ''; ?>><?php echo __('status_published'); ?></option>
                <option value="rascunho" <?php echo $status_filter === 'rascunho' ? 'selected' : ''; ?>><?php echo __('status_draft'); ?></option>
                <option value="revisao_pendente" <?php echo $status_filter === 'revisao_pendente' ? 'selected' : ''; ?>><?php echo __('status_pending'); ?></option>
                <option value="privado" <?php echo $status_filter === 'privado' ? 'selected' : ''; ?>><?php echo __('status_private'); ?></option>
            </select>
            <?php if (!empty($categorias)): ?>
                <select name="categoria" onchange="this.form.submit()"
                    class="px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 min-w-[150px]">
                    <option value=""><?php echo __('articles_filter_all_categories'); ?></option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $categoria_filter == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['nome']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <button type="submit"
                class="px-6 py-3 bg-primary-600 text-white rounded-xl text-sm font-bold transition-all hover:bg-primary-700 active:scale-95">
                <i data-lucide="search" class="w-4 h-4 inline-block mr-1"></i>
                <?php echo __('search_btn'); ?>
            </button>
            <?php if ($search !== '' || $status_filter !== '' || $categoria_filter !== ''): ?>
                <a href="<?php echo BASE_URL; ?>admin/articles"
                    class="px-6 py-3 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 rounded-xl text-sm font-bold transition-all hover:bg-slate-200 dark:hover:bg-slate-700 text-center">
                    <?php echo __('btn_clear'); ?>
                </a>
            <?php endif; ?>
        </div>
    </form>

    <div
        class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 overflow-hidden">

        <!-- Mobile List (Cards) -->
        <div class="grid grid-cols-1 divide-y divide-slate-100 dark:divide-slate-800 sm:hidden">
            <?php if (empty($artigos)): ?>
                <div class="px-6 py-12 text-center">
                    <i data-lucide="file-text" class="w-12 h-12 mx-auto text-slate-300 dark:text-slate-600 mb-4"></i>
                    <p class="text-slate-500 dark:text-slate-400 italic text-sm">
                        <?php echo __('search_no_results'); ?>
                    </p>
                </div>
            <?php else: ?>
                <?php foreach ($artigos as $post): ?>
                    <div class="p-6 space-y-4">
                        <div class="flex justify-between items-start gap-4">
                            <div class="flex-1">
                                <h3 class="font-bold text-zinc-900 dark:text-white leading-tight">
                                    <?php echo htmlspecialchars($post['titulo']); ?>
                                </h3>
                                <?php if (!empty($post['categoria_nome'])): ?>
                                    <p class="text-[10px] font-black uppercase text-slate-400 tracking-widest mt-1"><?php echo htmlspecialchars($post['categoria_nome']); ?></p>
                                <?php endif; ?>
                            </div>
                            <?php
                            $statusClasses = [
                                'publicado' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
                                'rascunho' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400',
                                'revisao_pendente' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                                'privado' => 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400'
                            ];
                            $statusLabels = [
                                'publicado' => __('status_published'),
                                'rascunho' => __('status_draft'),
                                'revisao_pendente' => __('status_pending'),
                                'privado' => __('status_private')
                            ];
                            ?>
                            <span class="px-2 py-1 rounded-md text-[9px] font-black uppercase tracking-tighter shrink-0 <?php echo $statusClasses[$post['status']] ?? $statusClasses['rascunho']; ?>">
                                <?php echo $statusLabels[$post['status']] ?? htmlspecialchars($post['status']); ?>
                            </span>
                        </div>

                        <div class="flex items-center justify-between pt-2">
                            <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest">
                                <?php echo formatarData($post['data_criacao'], false); ?>
                            </span>
                            <div class="flex gap-2">
                                <a href="<?php echo BASE_URL; ?>article/<?php echo $post['slug'] ?? $post['id']; ?>"
                                    class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800 text-slate-400 transition-all" target="_blank">
                                    <i data-lucide="eye" class="w-5 h-5"></i>
                                </a>
                                <a href="<?php echo BASE_URL; ?>admin/articles/edit?id=<?php echo $post['id']; ?>"
                                    class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-blue-600 transition-all">
                                    <i data-lucide="edit-3" class="w-5 h-5"></i>
                                </a>
                                <form method="POST" action="<?php echo BASE_URL; ?>admin/articles/delete" class="inline"
                                    onsubmit="return confirm('<?php echo __('confirm_delete'); ?>');">
                                    <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                    <input type="hidden" name="id" value="<?php echo (int) $post['id']; ?>">
                                    <button type="submit"
                                        class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-red-600 transition-all">
                                        <i data-lucide="trash-2" class="w-5 h-5"></i>
                                    </button>
                                </form>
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
                            <?php echo __('list_title'); ?>
                        </th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <?php echo __('menu_categories'); ?>
                        </th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Status
                        </th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <?php echo __('list_date'); ?>
                        </th>
                        <th
                            class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400 text-right">
                            <?php echo __('list_actions'); ?>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <?php if (empty($artigos)): ?>
                        <tr>
                            <td colspan="5"
                                class="px-8 py-12 text-center text-slate-500 dark:text-slate-400 italic text-sm">
                                <?php echo __('search_no_results'); ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php
                        $statusClasses = [
                            'publicado' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
                            'rascunho' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400',
                            'revisao_pendente' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                            'privado' => 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400'
                        ];
                        $statusLabels = [
                            'publicado' => __('status_published'),
                            'rascunho' => __('status_draft'),
                            'revisao_pendente' => __('status_pending'),
                            'privado' => __('status_private')
                        ];
                        ?>
                        <?php foreach ($artigos as $post): ?>
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors group">
                                <td class="px-8 py-5">
                                    <div
                                        class="text-sm font-bold text-zinc-900 dark:text-white">
                                        <?php echo htmlspecialchars($post['titulo']); ?>
                                    </div>
                                </td>
                                <td class="px-8 py-5 text-xs font-bold text-slate-500">
                                    <?php echo htmlspecialchars($post['categoria_nome'] ?? '—'); ?>
                                </td>
                                <td class="px-8 py-5">
                                    <span
                                        class="px-2 py-1 rounded-md text-[10px] font-black uppercase tracking-tighter <?php echo $statusClasses[$post['status']] ?? $statusClasses['rascunho']; ?>">
                                        <?php echo $statusLabels[$post['status']] ?? htmlspecialchars($post['status']); ?>
                                    </span>
                                </td>
                                <td class="px-8 py-5 text-xs font-bold text-slate-500">
                                    <?php echo formatarData($post['data_criacao'], true); ?>
                                </td>
                                <td class="px-8 py-5 text-right">
                                    <div class="flex justify-end gap-2">
                                        <a href="<?php echo BASE_URL; ?>article/<?php echo $post['slug'] ?? $post['id']; ?>"
                                            class="p-2 rounded-lg text-slate-400 transition-all"
                                            title="<?php echo __('btn_view'); ?>" target="_blank">
                                            <i data-lucide="eye" class="w-5 h-5"></i>
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>admin/articles/history?id=<?php echo (int) $post['id']; ?>"
                                            class="p-2 rounded-lg text-slate-400 hover:text-amber-600 transition-all"
                                            title="Histórico de versões">
                                            <i data-lucide="history" class="w-5 h-5"></i>
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>admin/articles/edit?id=<?php echo $post['id']; ?>"
                                            class="p-2 rounded-lg text-slate-400 hover:text-blue-600 transition-all"
                                            title="<?php echo __('btn_edit'); ?>">
                                            <i data-lucide="edit-3" class="w-5 h-5"></i>
                                        </a>
                                        <form method="POST" action="<?php echo BASE_URL; ?>admin/articles/delete" class="inline"
                                            onsubmit="return confirm('<?php echo __('confirm_delete'); ?>');">
                                            <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                            <input type="hidden" name="id" value="<?php echo (int) $post['id']; ?>">
                                            <button type="submit"
                                                class="p-2 rounded-lg text-slate-400 hover:text-red-600 transition-all"
                                                title="<?php echo __('btn_delete'); ?>">
                                                <i data-lucide="trash-2" class="w-5 h-5"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <?php if ($totalPaginas > 1): ?>
        <nav class="mt-10 flex justify-center">
            <ul class="flex items-center gap-2">
                <?php
                $range = 2;
                if ($pagina > 1): ?>
                    <li><a class="w-10 h-10 flex items-center justify-center rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-slate-800 text-slate-400 transition-all shadow-sm"
                            href="<?php echo $buildUrl(['page' => $pagina - 1]); ?>"><i data-lucide="chevron-left" class="w-4 h-4"></i></a>
                    </li>
                <?php endif; ?>

                <?php
                for ($i = 1; $i <= $totalPaginas; $i++) {
                    if ($i == 1 || $i == $totalPaginas || ($i >= $pagina - $range && $i <= $pagina + $range)) {
                        echo "<li><a class='w-10 h-10 flex items-center justify-center rounded-xl text-sm font-black transition-all " .
                            ($pagina == $i ? 'bg-primary-600 text-white shadow-lg shadow-primary-500/30' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-slate-800 text-slate-500 hover:border-primary-500') .
                            "' href='" . $buildUrl(['page' => $i]) . "'>$i</a></li>";
                    } elseif ($i == $pagina - $range - 1 || $i == $pagina + $range + 1) {
                        echo "<li class='text-slate-400 px-1'>...</li>";
                    }
                }
                ?>

                <?php if ($pagina < $totalPaginas): ?>
                    <li><a class="w-10 h-10 flex items-center justify-center rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-slate-800 text-slate-400 transition-all shadow-sm"
                            href="<?php echo $buildUrl(['page' => $pagina + 1]); ?>"><i data-lucide="chevron-right" class="w-4 h-4"></i></a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    <?php endif; ?>

</div>
