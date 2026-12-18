<div class="w-full px-4 py-8 sm:py-12">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6 mb-10">
        <div>
            <h1 class="text-3xl sm:text-4xl font-black text-zinc-900 dark:text-white tracking-tighter uppercase italic">
                <?php echo __('menu_pages'); ?>
            </h1>
        </div>
        <a href="<?php echo BASE_URL; ?>admin/pages/create"
            class="inline-flex items-center px-8 py-3.5 bg-primary-600 text-white rounded-2xl text-[11px] font-black uppercase tracking-widest shadow-xl shadow-primary-500/20 transition-all active:scale-95 justify-center">
            <i data-lucide="plus" class="w-4 h-4 mr-2"></i>
            <?php echo __('menu_new_page'); ?>
        </a>
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-100 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 flex items-center shadow-sm">
            <i data-lucide="check-circle" class="w-5 h-5 mr-3 flex-shrink-0"></i>
            <span class="text-sm font-bold">Operação realizada com sucesso!</span>
        </div>
    <?php endif; ?>

    <div
        class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 overflow-hidden">
        
        <!-- Mobile List (Cards) -->
        <div class="grid grid-cols-1 divide-y divide-slate-100 dark:divide-slate-800 sm:hidden">
            <?php foreach ($paginas as $p): ?>
                <div class="p-6 space-y-4">
                    <div class="flex justify-between items-start gap-4">
                        <div class="flex-1">
                            <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest block mb-1">Título</span>
                            <h3 class="font-bold text-zinc-900 dark:text-white leading-tight">
                                <?php echo htmlspecialchars($p['titulo']); ?>
                            </h3>
                            <div class="text-[10px] text-primary-600 font-mono mt-1">/page/<?php echo htmlspecialchars($p['slug']); ?></div>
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
                        $currentStatus = $p['status'] ?? ($p['ativa'] ? 'publicado' : 'rascunho');
                        ?>
                        <span class="px-2 py-1 rounded-md text-[9px] font-black uppercase tracking-tighter shrink-0 <?php echo $statusClasses[$currentStatus] ?? $statusClasses['rascunho']; ?>">
                            <?php echo htmlspecialchars($statusLabels[$currentStatus] ?? $currentStatus); ?>
                        </span>
                    </div>
                    
                    <div class="flex items-center justify-between pt-2">
                        <div class="flex flex-col">
                            <span class="text-[9px] font-black uppercase text-slate-400 tracking-widest">
                                <?php
                                $tiposLabels = [
                                    'conteudo' => __('page_type_normal'),
                                    'links' => __('page_type_links'),
                                    'accordion' => __('page_type_accordion')
                                ];
                                echo htmlspecialchars($tiposLabels[$p['tipo']] ?? $p['tipo']);
                                ?>
                            </span>
                            <span class="text-[10px] font-bold text-slate-500 mt-0.5">
                                <?php echo formatarData($p['data_criacao']); ?>
                            </span>
                        </div>
                        <div class="flex gap-2">
                            <a href="<?php echo BASE_URL; ?>page/<?php echo htmlspecialchars($p['slug']); ?>"
                                target="_blank" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800 text-slate-400 transition-all">
                                <i data-lucide="eye" class="w-5 h-5"></i>
                            </a>
                            <a href="<?php echo BASE_URL; ?>admin/pages/edit?id=<?php echo $p['id']; ?>"
                                class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-amber-600 transition-all">
                                <i data-lucide="edit-3" class="w-5 h-5"></i>
                            </a>
                            <form method="POST" action="<?php echo BASE_URL; ?>admin/pages/delete" class="inline"
                                onsubmit="return confirm('<?php echo __('confirm_delete'); ?>');">
                                <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                                <button type="submit"
                                    class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-red-600 transition-all">
                                    <i data-lucide="trash-2" class="w-5 h-5"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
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
                            <?php echo __('list_type'); ?>
                        </th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <?php echo __('list_status'); ?>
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
                    <?php foreach ($paginas as $p): ?>
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                            <td class="px-8 py-5">
                                <div class="font-bold text-sm text-zinc-900 dark:text-white">
                                    <?php echo htmlspecialchars($p['titulo']); ?>
                                </div>
                                <div class="text-[10px] text-slate-400 font-mono">
                                    /page/<?php echo htmlspecialchars($p['slug']); ?></div>
                            </td>
                            <td class="px-8 py-5">
                                <span
                                    class="text-[10px] font-bold uppercase text-slate-500 bg-slate-100 dark:bg-slate-800 px-2.5 py-1 rounded-lg">
                                    <?php
                                    $tiposLabels = [
                                        'conteudo' => __('page_type_normal'),
                                        'links' => __('page_type_links'),
                                        'accordion' => __('page_type_accordion')
                                    ];
                                    echo htmlspecialchars($tiposLabels[$p['tipo']] ?? $p['tipo']);
                                    ?>
                                </span>
                            </td>
                            <td class="px-8 py-5">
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
                                $currentStatus = $p['status'] ?? ($p['ativa'] ? 'publicado' : 'rascunho');
                                ?>
                                <span
                                    class="px-2 py-1 rounded-md text-[10px] font-black uppercase tracking-tighter <?php echo $statusClasses[$currentStatus] ?? $statusClasses['rascunho']; ?>">
                                    <?php echo htmlspecialchars($statusLabels[$currentStatus] ?? $currentStatus); ?>
                                </span>
                            </td>
                            <td class="px-8 py-5 text-xs font-bold text-slate-500">
                                <?php echo formatarData($p['data_criacao']); ?>
                            </td>
                            <td class="px-8 py-5 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="<?php echo BASE_URL; ?>page/<?php echo htmlspecialchars($p['slug']); ?>"
                                        target="_blank" class="p-2 text-slate-400 "
                                        title="<?php echo __('btn_view'); ?>"><i data-lucide="eye" class="w-4 h-4"></i></a>
                                    <a href="<?php echo BASE_URL; ?>admin/pages/edit?id=<?php echo $p['id']; ?>"
                                        class="p-2 text-slate-400 hover:text-amber-600"
                                        title="<?php echo __('btn_edit'); ?>"><i data-lucide="edit-3"
                                            class="w-4 h-4"></i></a>
                                    <form method="POST" action="<?php echo BASE_URL; ?>admin/pages/delete" class="inline"
                                        onsubmit="return confirm('<?php echo __('confirm_delete'); ?>');">
                                        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                                        <button type="submit"
                                            class="p-2 text-slate-400 hover:text-rose-600"
                                            title="<?php echo __('btn_delete'); ?>"><i data-lucide="trash-2"
                                                class="w-4 h-4"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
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
</div>

