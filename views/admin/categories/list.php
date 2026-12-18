<div class="w-full px-4 py-8 sm:py-12">
    <div class="mb-8 sm:mb-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl sm:text-4xl font-black tracking-tight text-zinc-900 dark:text-white uppercase italic">
                <?php echo __('menu_categories'); ?></h1>
        </div>
    </div>

    <?php if (!empty($msg)): ?>
        <div class="mb-6 p-4 bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400 rounded-2xl font-medium"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>
    <?php if (!empty($erro)): ?>
        <div class="mb-6 p-4 bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400 rounded-2xl font-medium"><?php echo htmlspecialchars($erro); ?></div>
    <?php endif; ?>

    <div class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 p-6 sm:p-8 mb-8 sm:mb-10">
        <form method="POST" action="<?php echo BASE_URL; ?>admin/categories" class="flex flex-col sm:flex-row gap-4 sm:items-end">
            <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
            <input type="hidden" name="nova_categoria" value="1">
            <div class="flex-1 w-full">
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-2 tracking-widest px-1"><?php echo __('list_category'); ?></label>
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
                    <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest mb-1"><?php echo __('list_title'); ?></span>
                    <span class="font-bold text-slate-800 dark:text-slate-200"><?php echo htmlspecialchars($c['nome']); ?></span>
                </div>
                <form method="POST" action="<?php echo BASE_URL; ?>admin/categories/delete" class="inline"
                    onsubmit="return confirm('<?php echo __('confirm_delete'); ?>');">
                    <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                    <input type="hidden" name="id" value="<?php echo (int) $c['id']; ?>">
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
                    <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400 text-right">
                        <?php echo __('list_actions'); ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <?php foreach ($categorias as $c): ?>
                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                        <td class="px-8 py-5 font-bold text-sm text-slate-700 dark:text-slate-200"><?php echo htmlspecialchars($c['nome']); ?></td>
                        <td class="px-8 py-5 text-right">
                            <form method="POST" action="<?php echo BASE_URL; ?>admin/categories/delete" class="inline"
                                onsubmit="return confirm('<?php echo __('confirm_delete'); ?>');">
                                <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                <input type="hidden" name="id" value="<?php echo (int) $c['id']; ?>">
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
</div>
