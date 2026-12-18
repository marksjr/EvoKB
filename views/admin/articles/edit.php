<div class="w-full px-4 sm:px-6 lg:px-8 py-8 md:py-12">
    <div class="mb-8 md:mb-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <h1 class="text-3xl md:text-4xl font-black tracking-tight uppercase italic"><?php echo __('art_edit_title'); ?>
        </h1>
        <div class="flex flex-wrap items-center gap-3">
            <a href="<?php echo BASE_URL; ?>admin/articles/history?id=<?php echo (int) $artigo['id']; ?>"
                class="px-5 py-3 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-slate-700 dark:text-slate-200 rounded-xl font-bold text-sm hover:bg-slate-50 dark:hover:bg-zinc-800 transition-all flex items-center gap-2">
                <i data-lucide="history" class="w-4 h-4"></i>
                Histórico (<?php echo (int) ($versionsCount ?? 0); ?>)
            </a>
            <button type="button" onclick="toggleAiPanel()"
                class="px-6 py-3 bg-primary-600 text-white rounded-xl font-black shadow-lg transition-all flex items-center justify-center gap-2">
                <i data-lucide="bot" class="w-5 h-5"></i> <?php echo __('art_btn_generate_content'); ?>
            </button>
        </div>
    </div>

    <?php require ROOT_PATH . 'views/partials/ai_panel.php'; ?>

    <form action="<?php echo BASE_URL; ?>admin/articles/edit?id=<?php echo $artigo['id']; ?>" method="POST"
        enctype="multipart/form-data"
        class="bg-white dark:bg-zinc-900 p-6 sm:p-10 rounded-[2rem] md:rounded-[2.5rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 space-y-8">
        <input type="hidden" name="id" value="<?php echo $artigo['id']; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
        <div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="md:col-span-2">
                    <label
                        class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('art_label_title'); ?>
                        *</label>
                    <input type="text" name="titulo" value="<?php echo htmlspecialchars($artigo['titulo']); ?>" required
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 transition-all">
                </div>
                <div>
                    <label
                        class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('art_status_label'); ?></label>
                    <select name="status"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 transition-all font-bold">
                        <option value="publicado" <?php echo $artigo['status'] == 'publicado' ? 'selected' : ''; ?>
                            class="text-emerald-600"><?php echo __('art_status_published'); ?></option>
                        <option value="rascunho" <?php echo $artigo['status'] == 'rascunho' ? 'selected' : ''; ?>
                            class="text-slate-500"><?php echo __('art_status_draft'); ?></option>
                        <option value="revisao_pendente" <?php echo $artigo['status'] == 'revisao_pendente' ? 'selected' : ''; ?> class="text-amber-600"><?php echo __('art_status_pending'); ?></option>
                        <option value="privado" <?php echo $artigo['status'] == 'privado' ? 'selected' : ''; ?>
                            class="text-rose-600"><?php echo __('art_status_private'); ?></option>
                    </select>
                </div>

                <div>
                    <label
                        class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('art_label_category'); ?></label>
                    <select name="categoria_id"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 transition-all">
                        <?php foreach ($categorias as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo ($c['id'] == $artigo['categoria_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['nome']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <div class="flex justify-between items-center mb-2">
                        <label
                            class="block text-xs font-black uppercase text-slate-400"><?php echo __('art_label_tags'); ?></label>
                        <button type="button" onclick="generateAiTags()"
                            class="text-[10px] font-black uppercase text-primary-600 flex items-center gap-1">
                            <i data-lucide="sparkles" class="w-3 h-3"></i> Sugerir Tags (IA)
                        </button>
                    </div>
                    <input type="text" id="tags" name="tags"
                        value="<?php echo htmlspecialchars($artigo['tags'] ?? ''); ?>"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 transition-all">
                </div>
            </div>

            <div class="mb-6">
                <div class="flex justify-between items-center mb-2">
                    <label
                        class="block text-xs font-black uppercase text-slate-400"><?php echo __('art_label_summary'); ?></label>
                    <button type="button" onclick="generateAiSummary()"
                        class="text-[10px] font-black uppercase text-primary-600 flex items-center gap-1">
                        <i data-lucide="sparkles" class="w-3 h-3"></i> Gerar Resumo (IA)
                    </button>
                </div>
                <textarea id="resumo" name="resumo" rows="3"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 transition-all"><?php echo htmlspecialchars($artigo['resumo']); ?></textarea>
            </div>

            <div class="mb-6">
                <label
                    class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('art_label_content'); ?></label>
                <textarea id="summernote" name="conteudo"><?php echo htmlspecialchars($artigo['conteudo']); ?></textarea>
            </div>

            <div class="mb-6">
                <label class="block text-xs font-black uppercase text-slate-400 mb-2">
                    Adicionar novos anexos (opcional — sem .php/.svg/.html)
                </label>
                <input type="file" name="anexos[]" multiple
                    class="block w-full text-sm text-slate-600 dark:text-slate-300 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-primary-50 file:text-primary-700 dark:file:bg-primary-900/30 dark:file:text-primary-300 hover:file:bg-primary-100 border border-slate-200 dark:border-slate-700 rounded-xl p-2 bg-slate-50 dark:bg-slate-800">
            </div>

            <div class="flex gap-4">
                <a href="<?php echo BASE_URL; ?>admin/articles"
                    class="flex-1 py-4 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 font-black rounded-2xl text-center hover:bg-slate-200 transition-all"><?php echo __('btn_cancel') ?? 'Cancelar'; ?></a>
                <button type="submit"
                    class="flex-[2] py-4 bg-primary-600 text-white font-black rounded-2xl shadow-xl shadow-primary-500/20 transition-all uppercase tracking-widest italic"><?php echo __('art_btn_save'); ?></button>
            </div>
        </div>
    </form>

    <?php if (!empty($anexos)): ?>
        <div class="mt-8 bg-white dark:bg-zinc-900 p-6 sm:p-8 rounded-[2rem] shadow-sm ring-1 ring-slate-200 dark:ring-zinc-800 space-y-4">
            <h2 class="text-sm font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 flex items-center gap-2">
                <i data-lucide="paperclip" class="w-4 h-4 text-primary-600"></i>
                Anexos vinculados (<?php echo count($anexos); ?>)
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <?php foreach ($anexos as $anexo): ?>
                    <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-800/50">
                        <div class="min-w-0">
                            <?php if (isSafeHref($anexo['caminho_arquivo'] ?? '')): ?>
                                <a href="<?php echo htmlspecialchars($anexo['caminho_arquivo'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer"
                                    class="text-sm font-bold text-zinc-900 dark:text-white hover:text-primary-600 truncate block">
                                    <?php echo htmlspecialchars($anexo['nome_original']); ?>
                                </a>
                            <?php else: ?>
                                <span class="text-sm font-bold text-zinc-900 dark:text-white truncate block"><?php echo htmlspecialchars($anexo['nome_original']); ?></span>
                            <?php endif; ?>
                            <span class="text-xs text-slate-500"><?php echo round(((int) $anexo['tamanho']) / 1024, 1); ?> KB</span>
                        </div>
                        <form method="POST" action="<?php echo BASE_URL; ?>admin/articles/attachments/delete"
                            onsubmit="return confirm('Remover este anexo permanentemente?');">
                            <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                            <input type="hidden" name="anexo_id" value="<?php echo (int) $anexo['id']; ?>">
                            <input type="hidden" name="artigo_id" value="<?php echo (int) $artigo['id']; ?>">
                            <button type="submit" class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-900/20 transition-colors" title="Remover anexo">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Scripts do Summernote e AI -->
<?php require ROOT_PATH . 'views/partials/summernote_theme.php'; ?>

<script>
    $(document).ready(function () {
        $('#summernote').summernote({
            height: 450,
            lang: 'pt-BR',
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'underline', 'clear']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ],
            callbacks: {
                onImageUpload: function (files) {
                    for (let i = 0; i < files.length; i++) {
                        sendFile(files[i], '#summernote');
                    }
                }
            }
        });

        // Force Summernote color swatches to display their colors in dark mode
        // This prevents Tailwind or other framework's !important background overrides
        function fixSummernoteColors() {
            $('.note-color-btn').each(function () {
                var color = $(this).attr('data-value');
                if (color) {
                    this.style.setProperty('background-color', color, 'important');
                }
            });
        }

        // Run immediately and also on click of color button because Summernote may re-render
        setTimeout(fixSummernoteColors, 500);
        $(document).on('click', '.note-color-btn', function () {
            setTimeout(fixSummernoteColors, 50);
        });
        $(document).on('click', 'button[data-original-title="Recent Color"], button[data-original-title="Color"]', function () {
            setTimeout(fixSummernoteColors, 50);
        });
    });

    function sendFile(file, editor) {
        let data = new FormData();
        data.append("image", file);
        data.append("csrf_token", "<?php echo gerarCsrfToken(); ?>");
        $.ajax({
            data: data,
            type: "POST",
            url: "<?php echo BASE_URL; ?>api/upload-image",
            cache: false,
            contentType: false,
            processData: false,
            success: function (url) {
                if (url.includes('uploads/')) {
                    $(editor).summernote('insertImage', url);
                } else {
                    alert('Erro no upload: ' + url);
                }
            }
        });
    }

    async function generateAiTags() {
        const conteudo = $('#summernote').summernote('code');
        if (stripHtml(conteudo).length < 20) { alert("<?php echo __('art_alert_content_empty'); ?>"); return; }
        const btn = event.currentTarget;
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '...';
        try {
            const formData = new FormData();
            formData.append('conteudo', conteudo);
            formData.append('csrf_token', '<?php echo gerarCsrfToken(); ?>');
            const response = await fetch('<?php echo BASE_URL; ?>api/suggest-tags', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.success) document.getElementById('tags').value = data.tags;
        } catch (e) { alert("<?php echo __('art_alert_tags_error'); ?>"); }
        btn.disabled = false;
        btn.innerHTML = originalText;
    }

    async function generateAiSummary() {
        const conteudo = $('#summernote').summernote('code');
        if (stripHtml(conteudo).length < 20) { alert("<?php echo __('art_alert_content_empty'); ?>"); return; }
        const btn = event.currentTarget;
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '...';
        try {
            const formData = new FormData();
            formData.append('conteudo', conteudo);
            formData.append('csrf_token', '<?php echo gerarCsrfToken(); ?>');
            const response = await fetch('<?php echo BASE_URL; ?>api/generate-summary', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.success) document.getElementById('resumo').value = data.resumo;
        } catch (e) { alert("<?php echo __('art_alert_summary_error'); ?>"); }
        btn.disabled = false;
        btn.innerHTML = originalText;
    }

    function stripHtml(html) {
        let tmp = document.createElement("DIV");
        tmp.innerHTML = html;
        return tmp.textContent || tmp.innerText || "";
    }

    async function processAiGeneration() {
        const prompt = document.getElementById('aiPrompt').value;
        if (prompt.length < 5) { alert("<?php echo __('art_alert_prompt_empty'); ?>"); return; }

        const btn = document.getElementById('btnGenerate');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 animate-spin"></i> <?php echo __('art_btn_generating'); ?>';
        lucide.createIcons();

        try {
            const formData = new FormData();
            formData.append('prompt', prompt);
            formData.append('csrf_token', '<?php echo gerarCsrfToken(); ?>');
            const response = await fetch('<?php echo BASE_URL; ?>api/generate-content', { method: 'POST', body: formData });
            const data = await response.json();
            if (data.success) {
                document.querySelector('input[name="titulo"]').value = data.title;
                document.getElementById('tags').value = data.tags;
                document.getElementById('resumo').value = data.summary;
                $('#summernote').summernote('code', data.content);
                document.getElementById('aiModal').classList.add('hidden');
            } else {
                alert("<?php echo __('art_alert_ai_error'); ?> " + (data.error || ""));
            }
        } catch (e) {
            alert("<?php echo __('art_alert_connection_error'); ?>");
        }

        btn.disabled = false;
        btn.innerHTML = originalText;
        lucide.createIcons();
    }

    $('form').on('submit', function (e) {
        var content = $('#summernote').summernote('code');
        document.getElementById('summernote').value = content;
    });
</script>

