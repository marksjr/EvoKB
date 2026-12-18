<div class="w-full px-4 py-8 md:py-12">
    <h1 class="text-3xl md:text-4xl font-black mb-8 md:mb-10 tracking-tight italic uppercase"><?php echo __('users_create_title'); ?></h1>
    
    <?php if (isset($error) && $error): ?>
        <div class="mb-6 p-4 bg-rose-50 dark:bg-rose-900/20 border border-rose-100 dark:border-rose-800 text-rose-700 dark:text-rose-400 rounded-2xl flex items-center gap-3 animate-in fade-in slide-in-from-top-4 duration-300">
            <i data-lucide="alert-circle" class="w-5 h-5"></i>
            <span class="font-bold text-sm"><?php echo $error; ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?php echo BASE_URL; ?>admin/users/create"
        class="bg-white dark:bg-zinc-900 p-6 md:p-10 rounded-[2rem] md:rounded-[2.5rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 space-y-8">
        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label
                    class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('profile_display_name'); ?></label>
                <input type="text" name="nome" required
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none">
            </div>
            <div>
                <label
                    class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('profile_id_externo'); ?></label>
                <input type="text" name="external_id"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none">
            </div>
            <div class="md:col-span-2">
                <label
                    class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('profile_full_name'); ?></label>
                <input type="text" name="nome_completo" required
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none">
            </div>
            <div>
                <label
                    class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('user_email'); ?></label>
                <input type="email" name="email" required
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none">
            </div>
            <div>
                <label
                    class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('login_password'); ?></label>
                <input type="password" name="senha" required
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none">
            </div>
            <div>
                <label
                    class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('user_level'); ?></label>
                <?php if ($is_admin): ?>
                    <select name="nivel" id="nivelSelect" onchange="togglePermissions()"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none">
                        <option value="usuario"><?php echo __('level_usuario'); ?></option>
                        <option value="editor"><?php echo __('level_editor'); ?></option>
                        <option value="admin"><?php echo __('level_admin'); ?></option>
                    </select>
                <?php else: ?>
                    <div
                        class="px-4 py-3 rounded-xl bg-slate-100 dark:bg-slate-800/50 text-slate-500 font-bold text-sm border border-slate-200 dark:border-slate-700">
                        <?php echo __('level_usuario'); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Granular Permissions -->
        <?php if ($is_admin): ?>
            <div id="permissionsSection" class="hidden space-y-4 pt-6 border-t border-slate-100 dark:border-slate-800">
                <h3 class="text-xs font-black uppercase text-slate-400 tracking-widest">
                    <?php echo __('form_permissions_editor_title'); ?></h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($all_permissions as $key => $label): ?>
                        <label
                            class="flex items-center gap-3 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800 cursor-pointer hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                            <input type="checkbox" name="permissoes[]" value="<?php echo $key; ?>"
                                class="w-5 h-5 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                            <span class="text-sm font-bold text-slate-700 dark:text-slate-200"><?php echo $label; ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="flex gap-4">
            <a href="<?php echo BASE_URL; ?>admin/users" class="flex-1 py-4 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 font-black rounded-2xl text-center hover:bg-slate-200 transition-all"><?php echo __('btn_cancel') ?? 'Cancelar'; ?></a>
            <button type="submit"
                class="flex-[2] py-4 bg-primary-600 text-white font-black rounded-2xl shadow-lg transition-all"><?php echo __('profile_save_btn'); ?></button>
        </div>
    </form>
</div>

<script>
    function togglePermissions() {
        const nivelSelect = document.getElementById('nivelSelect');
        const section = document.getElementById('permissionsSection');
        if (nivelSelect && section) {
            if (nivelSelect.value === 'editor') {
                section.classList.remove('hidden');
            } else {
                section.classList.add('hidden');
            }
        }
    }
    // Initialize on load
    togglePermissions();
</script>

