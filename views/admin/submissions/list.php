<div class="w-full px-4 py-8 sm:py-12">
    <div class="mb-10 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
        <h1 class="text-3xl sm:text-4xl font-black tracking-tight text-zinc-900 dark:text-white uppercase italic">
            <?php echo __('menu_form_submissions'); ?></h1>

        <?php if ($form_id): ?>
            <a href="<?php echo BASE_URL; ?>admin/submissions/export?form_id=<?php echo $form_id; ?>"
                class="inline-flex items-center px-8 py-3.5 bg-emerald-600 text-white font-black rounded-2xl text-[11px] font-black uppercase tracking-widest hover:bg-emerald-700 shadow-xl shadow-emerald-500/20 transition-all active:scale-95 justify-center">
                <i data-lucide="download" class="w-4 h-4 mr-2"></i>
                <?php echo __('btn_export_csv'); ?>
            </a>
        <?php endif; ?>
    </div>

    <div class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 p-6 sm:p-8 mb-10">
        <form method="GET" action="<?php echo BASE_URL; ?>admin/submissions" class="flex flex-col sm:flex-row gap-4 sm:items-end">
            <div class="flex-1 w-full">
                <label
                    class="block text-[10px] font-black uppercase text-slate-400 mb-2 tracking-widest px-1"><?php echo __('form_category'); ?></label>
                <select name="category_id" onchange="this.form.submit()"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-zinc-950 text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 transition-all text-sm font-medium">
                    <option value=""><?php echo __('form_all_categories'); ?></option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo $category_id == $c['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex-1 w-full">
                <label
                    class="block text-[10px] font-black uppercase text-slate-400 mb-2 tracking-widest px-1"><?php echo __('menu_forms'); ?></label>
                <select name="form_id" onchange="this.form.submit()"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-zinc-950 text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 transition-all text-sm font-medium">
                    <option value=""><?php echo __('form_all_forms'); ?></option>
                    <?php foreach ($all_forms as $f):
                        if ($category_id && $f['category_id'] != $category_id)
                            continue;
                        ?>
                        <option value="<?php echo $f['id']; ?>" <?php echo $form_id == $f['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($f['title']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit"
                class="w-full sm:w-auto px-8 py-3.5 bg-primary-600 text-white font-black rounded-xl text-[11px] uppercase tracking-widest shadow-lg shadow-primary-500/20 transition-all active:scale-95 flex items-center justify-center gap-2">
                <i data-lucide="filter" class="w-4 h-4"></i>
                <?php echo __('form_filter'); ?>
            </button>
        </form>
    </div>

    <div class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 overflow-hidden">
        
        <!-- Mobile List (Cards) -->
        <div class="grid grid-cols-1 divide-y divide-slate-100 dark:divide-slate-800 sm:hidden">
            <?php if (!$submissions): ?>
                <div class="px-6 py-12 text-center text-slate-500">
                    <?php echo __('search_no_results'); ?>
                </div>
            <?php endif; ?>
            <?php foreach ($submissions as $s): ?>
                <div class="p-6 space-y-4">
                    <div class="flex justify-between items-start gap-4">
                        <div class="flex-1">
                            <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest block mb-1">Formulário</span>
                            <h3 class="font-bold text-zinc-900 dark:text-white leading-tight">
                                <?php echo htmlspecialchars($s['form_title']); ?>
                            </h3>
                        </div>
                        <?php
                        $statusClass = 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400';
                        $statusLabel = $s['status'];
                        if ($s['status'] === 'Em Tratamento' || $s['status'] === 'In Progress') {
                            $statusClass = 'bg-amber-100 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400';
                            $statusLabel = __('form_status_processing');
                        } elseif ($s['status'] === 'Finalizado' || $s['status'] === 'Finished') {
                            $statusClass = 'bg-emerald-100 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400';
                            $statusLabel = __('form_status_finished');
                        } elseif ($s['status'] === 'Pendente' || $s['status'] === 'Pending') {
                            $statusLabel = __('form_status_pending');
                        }
                        ?>
                        <span class="px-2 py-1 rounded-md text-[9px] font-black uppercase tracking-tighter shrink-0 <?php echo $statusClass; ?>">
                            <?php echo htmlspecialchars($statusLabel); ?>
                        </span>
                    </div>

                    <div class="flex items-center gap-3 py-2">
                        <div class="w-10 h-10 rounded-2xl bg-primary-500/10 text-primary-600 flex items-center justify-center font-black text-sm shrink-0">
                            <?php echo strtoupper(substr($s['nome_completo'] ?: ($s['user_name'] ?: 'V'), 0, 1)); ?>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-700 dark:text-slate-200 truncate">
                                <?php echo htmlspecialchars($s['nome_completo'] ?: ($s['user_name'] ?: __('visitor'))); ?>
                            </p>
                            <p class="text-[10px] text-slate-400 font-medium uppercase tracking-tighter">
                                <?php echo formatarData($s['created_at'], true); ?>
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <div class="flex gap-2">
                            <a href="<?php echo BASE_URL; ?>admin/submissions/view?id=<?php echo $s['id']; ?>"
                                class="p-3 bg-slate-50 dark:bg-slate-800 text-slate-400 rounded-xl transition-all">
                                <i data-lucide="eye" class="w-5 h-5"></i>
                            </a>
                            <form method="POST" action="<?php echo BASE_URL; ?>admin/submissions/delete" class="inline"
                                onsubmit="return confirm('<?php echo __('confirm_delete'); ?>');">
                                <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                <input type="hidden" name="id" value="<?php echo (int) $s['id']; ?>">
                                <button type="submit"
                                    class="p-3 bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-rose-600 rounded-xl transition-all">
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
                            <?php echo __('form_title'); ?></th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <?php echo __('form_user'); ?></th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <?php echo __('form_submission_date'); ?></th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <?php echo __('list_status'); ?></th>
                        <th
                            class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400 text-right">
                            <?php echo __('list_actions'); ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <?php if (!$submissions): ?>
                        <tr>
                            <td colspan="5" class="px-8 py-12 text-center text-slate-500">
                                <?php echo __('search_no_results'); ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($submissions as $s): ?>
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors group">
                            <td class="px-8 py-5 font-bold text-sm text-slate-700 dark:text-slate-200"><?php echo htmlspecialchars($s['form_title']); ?></td>
                            <td class="px-8 py-5 text-sm">
                                <?php if ($s['user_id']): ?>
                                    <div class="font-bold text-zinc-900 dark:text-white">
                                        <?php echo htmlspecialchars($s['nome_completo'] ?: $s['user_name']); ?></div>
                                    <div class="text-[10px] text-slate-400 font-bold uppercase tracking-tighter">@<?php echo htmlspecialchars($s['user_name']); ?>
                                    </div>
                                    <?php if ($s['external_id']): ?>
                                        <div class="text-[10px] text-primary-500 font-black uppercase tracking-tighter">
                                            <?php echo __('form_external_id_label'); ?>:
                                            <?php echo htmlspecialchars($s['external_id']); ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-slate-400 italic"><?php echo __('visitor'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-8 py-5 text-sm text-slate-500 font-medium"><?php echo formatarData($s['created_at'], true); ?>
                            </td>
                            <td class="px-8 py-5">
                                <?php
                                $statusClass = 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400';
                                $statusLabel = $s['status'];
                                
                                if ($s['status'] === 'Em Tratamento' || $s['status'] === 'In Progress') {
                                    $statusClass = 'bg-amber-100 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400';
                                    $statusLabel = __('form_status_processing');
                                } elseif ($s['status'] === 'Finalizado' || $s['status'] === 'Finished') {
                                    $statusClass = 'bg-emerald-100 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400';
                                    $statusLabel = __('form_status_finished');
                                } elseif ($s['status'] === 'Pendente' || $s['status'] === 'Pending') {
                                    $statusLabel = __('form_status_pending');
                                }
                                ?>
                                <span
                                    class="text-[10px] font-black uppercase px-2.5 py-1 rounded-lg <?php echo $statusClass; ?>">
                                    <?php echo htmlspecialchars($statusLabel); ?>
                                </span>
                            </td>
                            <td class="px-8 py-5 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="<?php echo BASE_URL; ?>admin/submissions/view?id=<?php echo $s['id']; ?>"
                                        class="p-2 text-slate-400 transition-colors"
                                        title="<?php echo __('btn_view'); ?>"><i data-lucide="eye" class="w-4 h-4"></i></a>
                                    <form method="POST" action="<?php echo BASE_URL; ?>admin/submissions/delete" class="inline"
                                        onsubmit="return confirm('<?php echo __('confirm_delete'); ?>');">
                                        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int) $s['id']; ?>">
                                        <button type="submit"
                                            class="p-2 text-slate-400 hover:text-rose-600 transition-colors"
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

    <?php if (!empty($totalPages) && $totalPages > 1): ?>
        <div class="mt-8 flex flex-wrap items-center justify-center gap-2">
            <?php
            $baseQ = array_filter(['category_id' => $category_id ?? '', 'form_id' => $form_id ?? ''], fn($v) => $v !== '' && $v !== null);
            for ($p = 1; $p <= $totalPages; $p++):
                $qStr = http_build_query(array_merge($baseQ, ['page' => $p]));
            ?>
                <a href="<?php echo BASE_URL; ?>admin/submissions?<?php echo htmlspecialchars($qStr, ENT_QUOTES, 'UTF-8'); ?>"
                    class="px-4 py-2 rounded-xl text-sm font-bold <?php echo $p === ($page ?? 1) ? 'bg-primary-600 text-white' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-zinc-700'; ?>">
                    <?php echo $p; ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

