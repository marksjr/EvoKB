<?php
$search = $search ?? '';
$nivel_filter = $nivel_filter ?? '';
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$total = $total ?? count($usuarios);

$buildUrl = function($params = []) use ($search, $nivel_filter, $page) {
    $defaults = ['q' => $search, 'nivel' => $nivel_filter, 'page' => $page];
    $merged = array_filter(array_merge($defaults, $params), fn($v) => $v !== '' && $v !== 0);
    return BASE_URL . 'admin/users' . ($merged ? '?' . http_build_query($merged) : '');
};
?>
<div class="w-full px-4 py-8 sm:py-12">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6 mb-10">
        <div>
            <h1 class="text-3xl sm:text-4xl font-black text-zinc-900 dark:text-white tracking-tighter uppercase italic">
                <?php echo __('menu_users'); ?></h1>
            <p class="text-sm text-slate-400 mt-1"><?php echo $total; ?> <?php echo __('menu_users'); ?></p>
        </div>
        <a href="<?php echo BASE_URL; ?>admin/users/create"
            class="inline-flex items-center px-8 py-3.5 bg-primary-600 text-white rounded-2xl text-[11px] font-black uppercase tracking-widest shadow-xl shadow-primary-500/20 transition-all active:scale-95">
            <i data-lucide="user-plus" class="w-4 h-4 mr-2"></i>
            <?php echo __('btn_create'); ?>
        </a>
    </div>

    <!-- Search & Filter Bar -->
    <form method="GET" action="<?php echo BASE_URL; ?>admin/users" class="mb-6">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>"
                    placeholder="<?php echo __('users_search_placeholder'); ?>"
                    class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-zinc-900 dark:text-white placeholder-slate-400 outline-none focus:ring-2 focus:ring-primary-500 transition-all">
            </div>
            <select name="nivel" onchange="this.form.submit()"
                class="px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 min-w-[160px]">
                <option value=""><?php echo __('users_filter_all'); ?></option>
                <option value="admin" <?php echo $nivel_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                <option value="editor" <?php echo $nivel_filter === 'editor' ? 'selected' : ''; ?>>Editor</option>
                <option value="usuario" <?php echo $nivel_filter === 'usuario' ? 'selected' : ''; ?>><?php echo __('level_usuario'); ?></option>
            </select>
            <button type="submit"
                class="px-6 py-3 bg-primary-600 text-white rounded-xl text-sm font-bold transition-all hover:bg-primary-700 active:scale-95">
                <i data-lucide="search" class="w-4 h-4 inline-block mr-1"></i>
                <?php echo __('search_btn'); ?>
            </button>
            <?php if ($search !== '' || $nivel_filter !== ''): ?>
                <a href="<?php echo BASE_URL; ?>admin/users"
                    class="px-6 py-3 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 rounded-xl text-sm font-bold transition-all hover:bg-slate-200 dark:hover:bg-slate-700 text-center">
                    <?php echo __('btn_clear'); ?>
                </a>
            <?php endif; ?>
        </div>
    </form>

    <div class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 overflow-hidden">

        <?php if (empty($usuarios)): ?>
            <div class="py-16 text-center">
                <i data-lucide="users" class="w-12 h-12 mx-auto text-slate-300 dark:text-slate-600 mb-4"></i>
                <p class="text-sm text-slate-400"><?php echo __('users_no_results'); ?></p>
            </div>
        <?php else: ?>

        <!-- Mobile List (Cards) -->
        <div class="grid grid-cols-1 divide-y divide-slate-100 dark:divide-slate-800 sm:hidden">
            <?php foreach ($usuarios as $u): ?>
                <div class="p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-primary-500/10 text-primary-600 flex items-center justify-center font-black text-sm">
                                <?php echo strtoupper(substr($u['nome'], 0, 1)); ?>
                            </div>
                            <div>
                                <h3 class="font-bold text-zinc-900 dark:text-white"><?php echo htmlspecialchars($u['nome'] ?? ''); ?></h3>
                                <p class="text-[10px] font-black uppercase text-slate-400 tracking-widest"><?php echo htmlspecialchars($u['email'] ?? ''); ?></p>
                            </div>
                        </div>
                        <span class="text-[9px] font-black uppercase px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                            <?php echo __('level_' . $u['nivel']); ?>
                        </span>
                        <?php if (empty($u['ativo'])): ?>
                            <span class="text-[9px] font-black uppercase px-2.5 py-1 rounded-lg bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400">
                                <?php echo __('user_inactive'); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="flex justify-end pt-2">
                        <div class="flex gap-2">
                            <?php
                            $pode_editar = $is_admin || ($u['nivel'] === 'usuario');
                            if ($pode_editar): ?>
                                <a href="<?php echo BASE_URL; ?>admin/users/edit?id=<?php echo $u['id']; ?>"
                                    class="p-3 bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-amber-600 rounded-xl transition-all">
                                    <i data-lucide="edit-3" class="w-5 h-5"></i>
                                </a>
                                <form method="POST" action="<?php echo BASE_URL; ?>admin/users/delete" class="inline"
                                    onsubmit="return confirm('<?php echo __('confirm_delete'); ?>');">
                                    <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                    <input type="hidden" name="id" value="<?php echo (int) $u['id']; ?>">
                                    <button type="submit"
                                        class="p-3 bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-rose-600 rounded-xl transition-all">
                                        <i data-lucide="trash-2" class="w-5 h-5"></i>
                                    </button>
                                </form>
                            <?php else: ?>
                                <div class="p-3 bg-slate-50 dark:bg-slate-800 text-slate-200 dark:text-slate-700 rounded-xl"
                                    title="<?php echo __('form_level_protected'); ?>">
                                    <i data-lucide="lock" class="w-5 h-5"></i>
                                </div>
                            <?php endif; ?>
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
                            <?php echo __('profile_display_name'); ?></th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <?php echo __('user_email'); ?></th>
                        <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <?php echo __('user_level'); ?></th>
                        <th
                            class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400 text-right">
                            <?php echo __('list_actions'); ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <?php foreach ($usuarios as $u): ?>
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                            <td class="px-8 py-5">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-8 h-8 rounded-lg bg-primary-500/10 text-primary-600 flex items-center justify-center font-black text-xs">
                                        <?php echo strtoupper(substr($u['nome'], 0, 1)); ?></div>
                                    <span class="text-sm font-bold text-slate-700 dark:text-slate-200"><?php echo htmlspecialchars($u['nome'] ?? ''); ?></span>
                                </div>
                            </td>
                            <td class="px-8 py-5 text-sm text-slate-500 font-medium"><?php echo htmlspecialchars($u['email'] ?? ''); ?></td>
                            <td class="px-8 py-5">
                                <span class="text-[10px] font-black uppercase px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                                    <?php echo __('level_' . $u['nivel']); ?>
                                </span>
                                <?php if (empty($u['ativo'])): ?>
                                    <span class="text-[10px] font-black uppercase px-2.5 py-1 rounded-lg bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 ml-1">
                                        <?php echo __('user_inactive'); ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-8 py-5 text-right">
                                <div class="flex justify-end gap-2">
                                    <?php
                                    $pode_editar = $is_admin || ($u['nivel'] === 'usuario');
                                    if ($pode_editar): ?>
                                        <a href="<?php echo BASE_URL; ?>admin/users/edit?id=<?php echo $u['id']; ?>"
                                            class="p-2 text-slate-400 hover:text-amber-600 transition-colors"><i
                                                data-lucide="edit-3" class="w-4 h-4"></i></a>
                                        <form method="POST" action="<?php echo BASE_URL; ?>admin/users/delete" class="inline"
                                            onsubmit="return confirm('<?php echo __('confirm_delete'); ?>');">
                                            <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                            <input type="hidden" name="id" value="<?php echo (int) $u['id']; ?>">
                                            <button type="submit"
                                                class="p-2 text-slate-400 hover:text-rose-600 transition-colors"><i
                                                    data-lucide="trash-2" class="w-4 h-4"></i></button>
                                        </form>
                                    <?php else: ?>
                                        <span class="p-2 text-slate-200 dark:text-slate-800"
                                            title="<?php echo __('form_level_protected'); ?>"><i data-lucide="lock"
                                                class="w-4 h-4"></i></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="flex items-center justify-center gap-2 mt-8">
            <?php if ($page > 1): ?>
                <a href="<?php echo $buildUrl(['page' => $page - 1]); ?>"
                    class="px-4 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                    &larr;
                </a>
            <?php endif; ?>

            <?php
            $start = max(1, $page - 2);
            $end = min($totalPages, $page + 2);
            if ($start > 1): ?>
                <a href="<?php echo $buildUrl(['page' => 1]); ?>"
                    class="px-4 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">1</a>
                <?php if ($start > 2): ?>
                    <span class="px-2 text-slate-400">...</span>
                <?php endif; ?>
            <?php endif; ?>

            <?php for ($i = $start; $i <= $end; $i++): ?>
                <a href="<?php echo $buildUrl(['page' => $i]); ?>"
                    class="px-4 py-2 rounded-xl text-sm font-bold transition-colors <?php echo $i === $page
                        ? 'bg-primary-600 text-white shadow-lg shadow-primary-500/20'
                        : 'bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700'; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>

            <?php if ($end < $totalPages): ?>
                <?php if ($end < $totalPages - 1): ?>
                    <span class="px-2 text-slate-400">...</span>
                <?php endif; ?>
                <a href="<?php echo $buildUrl(['page' => $totalPages]); ?>"
                    class="px-4 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors"><?php echo $totalPages; ?></a>
            <?php endif; ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?php echo $buildUrl(['page' => $page + 1]); ?>"
                    class="px-4 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                    &rarr;
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
