<div class="w-full px-4 py-8 md:py-12">
    <h1 class="text-3xl md:text-4xl font-black mb-8 md:mb-10 tracking-tight italic uppercase"><?php echo __('users_edit_title'); ?></h1>
    
    <form method="POST" action="<?php echo BASE_URL; ?>admin/users/edit?id=<?php echo $user['id']; ?>"
        class="bg-white dark:bg-zinc-900 p-6 md:p-8 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 space-y-6">
        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('profile_display_name'); ?></label>
                <input type="text" name="nome" value="<?php echo htmlspecialchars($user['nome'] ?? ''); ?>" required class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none">
            </div>
            <div>
                <label class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('profile_id_externo'); ?></label>
                <input type="text" name="external_id" value="<?php echo htmlspecialchars($user['external_id'] ?? ''); ?>" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('profile_full_name'); ?></label>
                <input type="text" name="nome_completo" value="<?php echo htmlspecialchars($user['nome_completo'] ?? ''); ?>" required class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none">
            </div>
            <div>
                <label class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('user_email'); ?></label>
                <?php if ($is_admin || $is_self): ?>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none">
                <?php else: ?>
                    <input type="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" disabled class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800/50 text-slate-500 cursor-not-allowed outline-none">
                    <input type="hidden" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                <?php endif; ?>
            </div>
            <?php if ($is_admin || $is_self): ?>
            <div>
                <label class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('profile_new_password'); ?> (<?php echo __('users_pass_help'); ?>)</label>
                <input type="password" name="senha" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none">
            </div>
            <?php endif; ?>
            <?php if ($is_self): ?>
            <div>
                <label class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('profile_current_password') ?: 'Senha Atual (obrigatória ao alterar senha)'; ?></label>
                <input type="password" name="senha_atual" autocomplete="current-password" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none">
            </div>
            <?php endif; ?>
            <?php if ($is_admin && !$is_self): ?>
            <div>
                <label class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('user_status'); ?></label>
                <select name="ativo" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none">
                    <option value="1" <?php echo !empty($user['ativo']) ? 'selected' : ''; ?>><?php echo __('user_active'); ?></option>
                    <option value="0" <?php echo empty($user['ativo']) ? 'selected' : ''; ?>><?php echo __('user_inactive'); ?></option>
                </select>
            </div>
            <?php endif; ?>
            <div>
                <label class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('user_level'); ?></label>
                <?php if ($is_admin && !$is_self): ?>
                    <select name="nivel" id="nivelSelect" onchange="togglePermissions()" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none">
                        <option value="usuario" <?php echo $user['nivel'] == 'usuario' ? 'selected' : ''; ?>><?php echo __('level_usuario'); ?></option>
                        <option value="editor" <?php echo $user['nivel'] == 'editor' ? 'selected' : ''; ?>><?php echo __('level_editor'); ?></option>
                        <option value="admin" <?php echo $user['nivel'] == 'admin' ? 'selected' : ''; ?>><?php echo __('level_admin'); ?></option>
                    </select>
                <?php else: ?>
                    <div class="px-4 py-3 rounded-xl bg-slate-100 dark:bg-slate-800/50 text-slate-500 font-bold text-sm border border-slate-200 dark:border-slate-700">
                        <?php echo __('level_' . $user['nivel']); ?>
                        <?php if($is_self) echo ' <span class="text-[10px] opacity-50 font-normal italic">' . __('form_user_self_marker') . '</span>'; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Granular Permissions -->
        <?php if ($is_admin && !$is_self): ?>
            <div id="permissionsSection" class="<?php echo $user['nivel'] == 'editor' ? '' : 'hidden'; ?> space-y-4 pt-6 border-t border-slate-100 dark:border-slate-800">
                <h3 class="text-xs font-black uppercase text-slate-400 tracking-widest"><?php echo __('form_permissions_editor_title'); ?></h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($all_permissions as $key => $label): ?>
                    <label class="flex items-center gap-3 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800 cursor-pointer hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                        <input type="checkbox" name="permissoes[]" value="<?php echo $key; ?>" 
                            <?php echo in_array($key, $user_permissions) ? 'checked' : ''; ?>
                            class="w-5 h-5 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                        <span class="text-sm font-bold text-slate-700 dark:text-slate-200"><?php echo $label; ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php elseif ($user['nivel'] === 'editor'): ?>
            <!-- Read-only badges for the editor themselves -->
            <div class="space-y-4 pt-6 border-t border-slate-100 dark:border-slate-800">
                <h3 class="text-xs font-black uppercase text-slate-400 tracking-widest"><?php echo __('form_permissions_active_title'); ?></h3>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($all_permissions as $key => $label): if(in_array($key, $user_permissions)): ?>
                        <span class="px-3 py-1.5 rounded-lg bg-primary-50 dark:bg-primary-900/20 text-primary-600 dark:text-primary-400 text-xs font-bold border border-primary-100 dark:border-primary-900/30">
                            <?php echo $label; ?>
                        </span>
                    <?php endif; endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="flex gap-4">
            <a href="<?php echo BASE_URL; ?>admin/users" class="flex-1 py-4 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 font-black rounded-2xl text-center hover:bg-slate-200 transition-all"><?php echo __('btn_cancel') ?? 'Cancelar'; ?></a>
            <button type="submit" class="flex-[2] py-4 bg-primary-600 text-white font-black rounded-2xl shadow-lg transition-all"><?php echo __('profile_save_btn'); ?></button>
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
</script>

