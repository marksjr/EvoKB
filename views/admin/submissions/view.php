<div class="w-full px-4 py-8 sm:py-12">
    <div class="mb-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <a href="<?php echo BASE_URL; ?>admin/submissions" class="inline-flex items-center text-sm text-slate-500 mb-4 transition-colors font-bold">
                <i data-lucide="arrow-left" class="w-4 h-4 mr-1"></i>
                <?php echo __('btn_back'); ?>
            </a>
            <h1 class="text-3xl sm:text-4xl font-black tracking-tight text-zinc-900 dark:text-white uppercase italic"><?php echo __('form_view_submission'); ?></h1>
            <p class="text-slate-500 mt-2 font-medium"><?php echo htmlspecialchars($submission['form_title']); ?> • <?php echo formatarData($submission['created_at'], true); ?></p>
        </div>
        
        <div class="flex items-center gap-3">
            <?php 
            $statusClass = 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400';
            $statusLabel = __('form_status_pending');
            if ($submission['status'] === 'Em Tratamento' || $submission['status'] === 'In Progress') {
                $statusClass = 'bg-amber-100 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400';
                $statusLabel = __('form_status_processing');
            }
            if ($submission['status'] === 'Finalizado' || $submission['status'] === 'Finished') {
                $statusClass = 'bg-emerald-100 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400';
                $statusLabel = __('form_status_finished');
            }
            ?>
            <span class="text-[10px] font-black uppercase px-4 py-2 rounded-full shadow-sm <?php echo $statusClass; ?>">
                <?php echo $statusLabel; ?>
            </span>
        </div>
    </div>

    <?php if (isset($msg) && $msg): ?>
    <div class="bg-emerald-500 text-white p-4 rounded-2xl mb-8 font-bold shadow-lg shadow-emerald-500/20 flex items-center">
        <i data-lucide="check-circle" class="w-5 h-5 mr-3 shrink-0"></i>
        <span class="text-sm"><?php echo $msg; ?></span>
    </div>
    <?php endif; ?>

    <?php if (isset($erro) && $erro): ?>
    <div class="bg-rose-500 text-white p-4 rounded-2xl mb-8 font-bold shadow-lg shadow-rose-500/20 flex items-center">
        <i data-lucide="alert-circle" class="w-5 h-5 mr-3 shrink-0"></i>
        <span class="text-sm"><?php echo $erro; ?></span>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 sm:gap-10">
        <!-- Main Content: Submitted Data -->
        <div class="lg:col-span-2 space-y-8">
            <div class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 p-6 sm:p-12">
                <h3 class="font-black mb-8 uppercase tracking-widest text-slate-400 text-[10px] italic"><?php echo __('form_data_title'); ?></h3>
                
                <div class="space-y-8">
                    <?php if ($responses): ?>
                        <?php foreach ($responses as $label => $value): ?>
                            <div class="border-b border-slate-50 dark:border-slate-800 pb-8 last:border-0 last:pb-0">
                                <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-widest px-1"><?php echo htmlspecialchars($label); ?></label>
                                <div class="text-lg font-medium text-slate-700 dark:text-slate-200 px-1">
                                    <?php
                                    if (is_string($value) && (strpos($value, 'uploads/form/') !== false || strpos($value, 'storage/private_uploads/form/') !== false)) {
                                        // Suporte a múltiplos arquivos separados por vírgula (download autenticado)
                                        $filePaths = array_map('trim', explode(',', $value));
                                        $fileCount = count($filePaths);
                                        if ($fileCount > 1): ?>
                                            <p class="text-xs text-slate-400 mb-3"><?php echo $fileCount; ?> arquivo(s)</p>
                                        <?php endif; ?>
                                        <div class="space-y-4">
                                        <?php foreach ($filePaths as $filePath):
                                            if (empty($filePath)) continue;
                                            $fileBase = basename($filePath);
                                            $viewHref = BASE_URL . 'admin/submissions/download?file=' . urlencode($fileBase);
                                            $dlHref = $viewHref . '&download=1';
                                            $ext = strtolower(pathinfo($fileBase, PATHINFO_EXTENSION));
                                            $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
                                            if ($isImage): ?>
                                                <div class="space-y-3">
                                                    <a href="<?php echo htmlspecialchars($viewHref, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="inline-block group relative max-w-full overflow-hidden rounded-2xl">
                                                        <img src="<?php echo htmlspecialchars($viewHref, ENT_QUOTES, 'UTF-8'); ?>" class="max-w-full sm:max-w-md rounded-2xl shadow-md border border-slate-200 dark:border-slate-800 group-hover:scale-[1.02] transition-transform duration-500">
                                                        <div class="absolute inset-0 bg-zinc-900/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                                            <span class="bg-white dark:bg-zinc-900 px-4 py-2 rounded-xl text-xs font-black uppercase tracking-widest shadow-2xl"><?php echo __('form_view_full_size'); ?></span>
                                                        </div>
                                                    </a>
                                                    <div class="flex flex-wrap gap-3">
                                                        <a href="<?php echo htmlspecialchars($viewHref, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-5 py-2.5 bg-slate-50 dark:bg-slate-800 hover:text-white text-slate-600 dark:text-slate-300 rounded-xl transition-all font-black text-[10px] uppercase tracking-widest">
                                                            <i data-lucide="eye" class="w-4 h-4"></i> <?php echo __('btn_view'); ?>
                                                        </a>
                                                        <a href="<?php echo htmlspecialchars($dlHref, ENT_QUOTES, 'UTF-8'); ?>" class="inline-flex items-center gap-2 px-5 py-2.5 bg-slate-50 dark:bg-slate-800 hover:bg-emerald-600 hover:text-white text-slate-600 dark:text-slate-300 rounded-xl transition-all font-black text-[10px] uppercase tracking-widest">
                                                            <i data-lucide="download" class="w-4 h-4"></i> <?php echo __('btn_download'); ?>
                                                        </a>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="flex flex-wrap items-center gap-3 p-3 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-100 dark:border-slate-800">
                                                    <i data-lucide="file" class="w-5 h-5 text-slate-400"></i>
                                                    <span class="text-sm font-medium text-slate-600 dark:text-slate-300"><?php echo htmlspecialchars($fileBase); ?></span>
                                                    <div class="flex gap-2 ml-auto">
                                                        <a href="<?php echo htmlspecialchars($viewHref, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-4 py-2 bg-white dark:bg-slate-800 hover:text-white text-slate-600 dark:text-slate-300 rounded-lg transition-all font-black text-[10px] uppercase tracking-widest border border-slate-200 dark:border-slate-700">
                                                            <i data-lucide="eye" class="w-3 h-3"></i> <?php echo __('btn_view'); ?>
                                                        </a>
                                                        <a href="<?php echo htmlspecialchars($dlHref, ENT_QUOTES, 'UTF-8'); ?>" class="inline-flex items-center gap-2 px-4 py-2 bg-white dark:bg-slate-800 hover:bg-emerald-600 hover:text-white text-slate-600 dark:text-slate-300 rounded-lg transition-all font-black text-[10px] uppercase tracking-widest border border-slate-200 dark:border-slate-700">
                                                            <i data-lucide="download" class="w-3 h-3"></i> <?php echo __('btn_download'); ?>
                                                        </a>
                                                    </div>
                                                </div>
                                            <?php endif;
                                        endforeach; ?>
                                        </div>
                                    <?php } else {
                                        $displayValue = (string)$value;
                                        $fType = $fieldTypes[$label] ?? '';
                                        // Só converter 1/0 para Sim/Não em campos de checkbox (confirmação)
                                        if ($fType === 'checkbox' && $displayValue === '1') {
                                            echo htmlspecialchars(__('view_feedback_yes'));
                                        } elseif ($fType === 'checkbox' && $displayValue === '0') {
                                            echo htmlspecialchars(__('view_feedback_no'));
                                        } else {
                                            echo nl2br(htmlspecialchars($displayValue ?: '-'));
                                        }
                                    }
                                    ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="py-12 text-center text-slate-400 italic">
                            <?php echo __('form_no_data'); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar: Info & Status -->
        <div class="space-y-8">
            <!-- Status Card -->
            <div class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 p-8">
                <h3 class="font-black mb-6 uppercase tracking-widest text-slate-400 text-[10px] italic"><?php echo __('form_manage_status'); ?></h3>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                    <div class="space-y-4">
                        <select name="status" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-zinc-950 text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 font-bold text-sm appearance-none transition-all">
                            <option value="Pendente" <?php echo $submission['status'] === 'Pendente' ? 'selected' : ''; ?>><?php echo __('form_status_pending'); ?></option>
                            <option value="Em Tratamento" <?php echo $submission['status'] === 'Em Tratamento' ? 'selected' : ''; ?>><?php echo __('form_status_processing'); ?></option>
                            <option value="Finalizado" <?php echo $submission['status'] === 'Finalizado' ? 'selected' : ''; ?>><?php echo __('form_status_finished'); ?></option>
                        </select>
                        <button type="submit" class="w-full px-6 py-4 bg-primary-600 text-white font-black rounded-xl shadow-xl shadow-primary-500/20 transition-all uppercase text-[11px] tracking-widest active:scale-95">
                            <?php echo __('btn_update_status'); ?>
                        </button>
                    </div>
                </form>
            </div>

            <!-- User Info Card -->
            <div class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 p-8">
                <h3 class="font-black mb-6 uppercase tracking-widest text-slate-400 text-[10px] italic"><?php echo __('form_submission_info'); ?></h3>
                <div class="space-y-6">
                    <?php if ($submission['user_id']): ?>
                        <?php if ($submission['nome_completo']): ?>
                        <div>
                            <label class="block text-[9px] font-black uppercase text-slate-400 mb-1 tracking-widest"><?php echo __('form_full_name_label'); ?></label>
                            <div class="text-sm font-bold text-zinc-900 dark:text-white leading-tight"><?php echo htmlspecialchars($submission['nome_completo']); ?></div>
                        </div>
                        <?php endif; ?>

                        <div>
                            <label class="block text-[9px] font-black uppercase text-slate-400 mb-1 tracking-widest"><?php echo __('form_username_label'); ?></label>
                            <div class="text-sm font-bold text-zinc-900 dark:text-white italic">@<?php echo htmlspecialchars($submission['user_name']); ?></div>
                        </div>

                        <?php if ($submission['external_id']): ?>
                        <div>
                            <label class="block text-[9px] font-black uppercase text-slate-400 mb-1 tracking-widest"><?php echo __('form_external_id_label'); ?></label>
                            <div class="text-sm font-black text-primary-600 dark:text-primary-400 tracking-tighter uppercase"><?php echo htmlspecialchars($submission['external_id']); ?></div>
                        </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div>
                            <label class="block text-[9px] font-black uppercase text-slate-400 mb-1 tracking-widest"><?php echo __('form_user'); ?></label>
                            <div class="text-sm font-bold text-slate-500 italic uppercase tracking-widest"><?php echo __('visitor'); ?></div>
                        </div>
                    <?php endif; ?>

                    <div class="pt-6 border-t border-slate-50 dark:border-slate-800/50 space-y-5">
                        <div>
                            <label class="block text-[9px] font-black uppercase text-slate-400 mb-1 tracking-widest"><?php echo __('form_submission_date'); ?></label>
                            <div class="text-xs font-bold text-slate-600 dark:text-slate-300"><?php echo formatarData($submission['created_at'], true); ?></div>
                        </div>
                        <div>
                            <label class="block text-[9px] font-black uppercase text-slate-400 mb-1 tracking-widest"><?php echo __('form_response_id'); ?></label>
                            <div class="text-xs font-bold text-slate-600 dark:text-slate-300">#<?php echo $submission['id']; ?></div>
                        </div>
                    </div>
                </div>
                <div class="mt-8 pt-8 border-t border-slate-100 dark:border-slate-800">
                    <form method="POST" action="<?php echo BASE_URL; ?>admin/submissions/delete" onsubmit="return confirm('<?php echo __('confirm_delete'); ?>');">
                        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $submission['id']; ?>">
                        <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-3 bg-rose-500/10 hover:bg-rose-500 text-rose-600 hover:text-white rounded-xl text-[10px] font-black uppercase tracking-widest transition-all">
                            <i data-lucide="trash-2" class="w-4 h-4 mr-2"></i>
                            <?php echo __('btn_delete'); ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
