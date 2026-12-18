<main class="w-full px-4 py-8 md:py-12">

    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 mb-8 md:mb-10">
        <div class="flex items-center gap-4 md:gap-6">
            <a href="<?php echo BASE_URL; ?>admin/languages"
                class="p-2.5 md:p-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-slate-800 text-slate-400 shadow-sm transition-all group">
                <i data-lucide="arrow-left" class="w-5 h-5 md:w-6 md:h-6 group-hover:-translate-x-1 transition-transform"></i>
            </a>
            <div>
                <h1 class="text-2xl md:text-4xl font-black tracking-tighter uppercase italic leading-tight"><?php echo __('trans_title'); ?>:
                    <?php echo strtoupper($langCode); ?></h1>
                <p class="text-slate-500 italic mt-1 text-sm"><?php echo __('trans_subtitle'); ?></p>
            </div>
        </div>
        <div class="flex flex-col md:flex-row lg:items-center gap-3 w-full lg:w-auto">
            <form method="GET" class="flex gap-2 w-full lg:w-auto">
                <input type="hidden" name="code" value="<?php echo $langCode; ?>">
                <div class="relative flex-grow">
                    <i data-lucide="search"
                        class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                        placeholder="<?php echo __('trans_label_search'); ?>"
                        class="w-full lg:w-80 pl-11 pr-4 py-3 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-zinc-900 outline-none focus:ring-2 focus:ring-primary-500 transition-all font-medium text-sm">
                </div>
                <button type="submit"
                    class="bg-zinc-900 dark:bg-slate-800 text-white px-6 py-3 rounded-2xl font-black uppercase text-[10px] tracking-widest transition-all shadow-lg"><?php echo __('trans_btn_filter'); ?></button>
            </form>

            <button type="submit" form="formTranslate"
                class="w-full md:w-auto bg-primary-600 text-white px-6 py-3 rounded-2xl font-black uppercase text-[10px] tracking-widest transition-all shadow-lg flex items-center justify-center gap-2 hover:shadow-primary-500/40">
                <i data-lucide="save" class="w-4 h-4"></i> <?php echo __('trans_btn_save'); ?>
            </button>

            <?php if ($langCode !== 'pt'): ?>
                <button type="button" id="btnTranslateAI" onclick="startAiTranslation()"
                    class="w-full md:w-auto bg-primary-600 text-white px-6 py-3 rounded-2xl font-black uppercase text-[10px] tracking-widest transition-all shadow-lg flex items-center justify-center gap-2">
                    <i data-lucide="sparkles" class="w-4 h-4"></i> <?php echo __('trans_ai_btn'); ?>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div id="aiStatus"
        class="hidden mb-8 p-4 bg-primary-500 text-white rounded-2xl flex flex-col sm:flex-row items-center justify-between font-bold shadow-lg animate-pulse gap-3">
        <div class="flex items-center gap-3">
            <i data-lucide="loader-2" class="w-5 h-5 animate-spin"></i>
            <span id="aiStatusText" class="text-sm"><?php echo __('trans_ai_batch_status'); ?></span>
        </div>
        <span id="aiProgress"
            class="text-[10px] opacity-80 uppercase tracking-widest"><?php echo __('trans_ai_wait'); ?></span>
    </div>

    <?php if ($msg): ?>
        <div
            class="mb-8 p-4 bg-emerald-500 text-white rounded-2xl flex items-center gap-3 font-bold shadow-lg shadow-emerald-500/20 text-sm">
            <i data-lucide="check-circle" class="w-5 h-5"></i> <?php echo $msg; ?>
        </div>
    <?php endif; ?>

    <form method="POST" id="formTranslate" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
        <div
            class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 overflow-hidden">
                <table class="w-full text-left border-collapse">
                    <thead
                        class="sticky top-[65px] bg-slate-50 dark:bg-slate-800 z-10 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="px-4 md:px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                <?php echo __('trans_header_key'); ?></th>
                            <th class="px-4 md:px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                <?php echo __('trans_header_value'); ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php foreach ($chaves as $k): ?>
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                                <td class="px-4 md:px-8 py-6 w-1/3 align-top">
                                    <code
                                        class="text-[10px] md:text-[11px] font-black font-mono text-primary-600 bg-primary-500/5 dark:bg-primary-500/10 px-2 md:px-3 py-1.5 rounded-lg border border-primary-500/10 break-all"><?php echo $k['chave']; ?></code>
                                </td>
                                <td class="px-4 md:px-8 py-6">
                                    <textarea name="t[<?php echo $k['id']; ?>]" rows="1"
                                        class="w-full bg-slate-50/50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-700 rounded-xl px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-primary-500 focus:bg-white dark:focus:bg-slate-800 transition-all outline-none"
                                        oninput='this.style.height = "";this.style.height = this.scrollHeight + "px"'><?php echo htmlspecialchars($k['valor'] ?? ''); ?></textarea>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
        </div>
        <div class="flex justify-end pt-4">
            <button type="submit"
                class="w-full lg:w-auto px-12 py-5 bg-primary-600 text-white font-black rounded-2xl md:rounded-[2rem] shadow-2xl shadow-primary-500/40 md:hover:scale-[1.02] active:scale-95 transition-all flex items-center justify-center gap-3 uppercase tracking-widest italic">
                <i data-lucide="save" class="w-6 h-6"></i>
                <?php echo __('trans_btn_save'); ?>
            </button>
        </div>
    </form>
</main>
<script>
    lucide.createIcons();
    // Auto-resize textareas on load
    document.querySelectorAll('textarea').forEach(el => {
        el.style.height = el.scrollHeight + "px";
    });

    async function startAiTranslation() {
        if (!confirm("<?php echo __('trans_ai_confirm'); ?>")) return;

        const btn = document.getElementById('btnTranslateAI');
        const statusBox = document.getElementById('aiStatus');
        const statusText = document.getElementById('aiStatusText');
        const progressText = document.getElementById('aiProgress');

        btn.disabled = true;
        statusBox.classList.remove('hidden');

        let totalTranslated = 0;
        let isFinished = false;

        const lang_processing = "<?php echo __('trans_ai_processing'); ?>";
        const lang_next_batch = "<?php echo __('trans_ai_next_batch'); ?>";
        const lang_finished = "<?php echo __('trans_ai_finished'); ?>";
        const lang_status_finished = "<?php echo __('trans_ai_status_finished'); ?>";
        const lang_conn_error = "<?php echo __('trans_ai_conn_error'); ?>";

        // PASSO 1: Resetar valores que estão iguais ao PT (Preparação)
        statusText.textContent = "<?php echo __('trans_ai_preparing'); ?>";
        try {
            const resetData = new FormData();
            resetData.append('lang', '<?php echo $langCode; ?>');
            resetData.append('action', 'reset');
            resetData.append('csrf_token', '<?php echo gerarCsrfToken(); ?>');
            await fetch('<?php echo BASE_URL; ?>api/translate-ai', { method: 'POST', body: resetData });
        } catch (e) { console.error("Erro no reset, tentando prosseguir..."); }

        // PASSO 2: Loop de Tradução
        while (!isFinished) {
            try {
                const formData = new FormData();
                formData.append('lang', '<?php echo $langCode; ?>');
                formData.append('action', 'translate');
                formData.append('csrf_token', '<?php echo gerarCsrfToken(); ?>');

                const response = await fetch('<?php echo BASE_URL; ?>api/translate-ai', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    if (data.finished) {
                        isFinished = true;
                        statusText.textContent = lang_finished;
                        progressText.textContent = lang_status_finished;
                        alert(data.message);
                        location.reload();
                    } else {
                        totalTranslated += data.count;
                        statusText.textContent = lang_processing.replace(':count', totalTranslated);
                        progressText.textContent = lang_next_batch;
                    }
                } else {
                    alert("Erro: " + data.error);
                    isFinished = true;
                }
            } catch (e) {
                alert(lang_conn_error);
                isFinished = true;
            }
        }

        btn.disabled = false;
        statusBox.classList.add('hidden');
    }
</script>