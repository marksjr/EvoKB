<div class="w-full px-4 py-8 sm:py-12">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6 mb-10">
        <div>
            <h1 class="text-3xl sm:text-4xl font-black text-zinc-900 dark:text-white tracking-tighter uppercase italic">
                <?php echo __('menu_forms'); ?></h1>
        </div>
        <div class="flex flex-col sm:flex-row gap-3">
            <a href="<?php echo BASE_URL; ?>admin/form-categories"
                class="inline-flex items-center px-6 py-3.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 rounded-2xl text-[11px] font-black uppercase tracking-widest hover:bg-slate-50 dark:hover:bg-slate-700 transition-all shadow-sm justify-center">
                <i data-lucide="folder" class="w-4 h-4 mr-2"></i>
                <?php echo __('menu_form_categories'); ?>
            </a>
            <a href="<?php echo BASE_URL; ?>admin/forms/create"
                class="inline-flex items-center px-8 py-3.5 bg-primary-600 text-white rounded-2xl text-[11px] font-black uppercase tracking-widest shadow-xl shadow-primary-500/20 transition-all active:scale-95 justify-center">
                <i data-lucide="plus" class="w-4 h-4 mr-2"></i>
                <?php echo __('btn_create'); ?>
            </a>
        </div>
    </div>

    <div class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 overflow-hidden">
        
        <!-- Mobile List (Cards) -->
        <div class="grid grid-cols-1 divide-y divide-slate-100 dark:divide-slate-800 sm:hidden">
            <?php foreach ($forms as $f): ?>
                <div class="p-6 space-y-4">
                    <div class="flex justify-between items-start gap-4">
                        <div class="flex-1">
                            <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest block mb-1">Título</span>
                            <h3 class="font-bold text-zinc-900 dark:text-white leading-tight">
                                <?php echo htmlspecialchars($f['title'] ?? ''); ?>
                            </h3>
                        </div>
                        <span class="text-[9px] font-black uppercase px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 shrink-0">
                            <?php echo htmlspecialchars($f['category_name'] ?? '-'); ?>
                        </span>
                    </div>
                    
                    <div class="flex justify-end pt-2">
                        <div class="flex gap-2">
                            <button onclick="copyFormLink('<?php echo $f['slug']; ?>')"
                                class="p-3 bg-slate-50 dark:bg-slate-800 text-slate-400 rounded-xl transition-all"
                                title="<?php echo __('btn_copy'); ?> Link">
                                <i data-lucide="link" class="w-5 h-5"></i>
                            </button>
                            <a href="<?php echo BASE_URL; ?>form/<?php echo $f['slug']; ?>" target="_blank"
                                class="p-3 bg-slate-50 dark:bg-slate-800 text-slate-400 rounded-xl transition-all">
                                <i data-lucide="eye" class="w-5 h-5"></i>
                            </a>
                            <a href="<?php echo BASE_URL; ?>admin/forms/edit?id=<?php echo $f['id']; ?>"
                                class="p-3 bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-amber-600 rounded-xl transition-all">
                                <i data-lucide="edit-3" class="w-5 h-5"></i>
                            </a>
                            <form method="POST" action="<?php echo BASE_URL; ?>admin/forms/delete" class="inline"
                                onsubmit="return confirm('<?php echo __('confirm_delete'); ?>');">
                                <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                <input type="hidden" name="id" value="<?php echo (int) $f['id']; ?>">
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
                            <?php echo __('form_category'); ?></th>
                        <th
                            class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400 text-right">
                            <?php echo __('list_actions'); ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <?php foreach ($forms as $f): ?>
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                            <td class="px-8 py-5 font-bold text-sm text-slate-700 dark:text-slate-200">
                                <?php echo htmlspecialchars($f['title'] ?? ''); ?>
                            </td>
                            <td class="px-8 py-5">
                                <span
                                    class="text-[10px] font-black uppercase px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                                    <?php echo htmlspecialchars($f['category_name'] ?? '-'); ?>
                                </span>
                            </td>
                            <td class="px-8 py-5 text-right">
                                <div class="flex justify-end gap-2">
                                    <button onclick="copyFormLink('<?php echo $f['slug']; ?>')"
                                        class="p-2 text-slate-400 transition-colors"
                                        title="<?php echo __('btn_copy'); ?> Link">
                                        <i data-lucide="link" class="w-4 h-4"></i>
                                    </button>
                                    <a href="<?php echo BASE_URL; ?>form/<?php echo $f['slug']; ?>" target="_blank"
                                        class="p-2 text-slate-400 "
                                        title="<?php echo __('btn_view'); ?>"><i data-lucide="eye" class="w-4 h-4"></i></a>
                                    <a href="<?php echo BASE_URL; ?>admin/forms/edit?id=<?php echo $f['id']; ?>"
                                        class="p-2 text-slate-400 hover:text-amber-600"
                                        title="<?php echo __('btn_edit'); ?>"><i data-lucide="edit-3"
                                            class="w-4 h-4"></i></a>
                                    <form method="POST" action="<?php echo BASE_URL; ?>admin/forms/delete" class="inline"
                                        onsubmit="return confirm('<?php echo __('confirm_delete'); ?>');">
                                        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int) $f['id']; ?>">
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
</div>

<script>
    function copyFormLink(slug) {
        const baseUrl = '<?php echo (isset($_SERVER['HTTPS']) ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . BASE_URL; ?>';
        const fullUrl = `${baseUrl}form/${slug}`;

        navigator.clipboard.writeText(fullUrl).then(() => {
            alert("<?php echo __('view_copy_success'); ?>");
        }).catch(err => {
            console.error('Erro ao copiar: ', err);
        });
    }
</script>

