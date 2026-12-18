<div class="w-full px-4 sm:px-6 lg:px-8 py-8 md:py-12">
    <div class="mb-8 md:mb-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <h1 class="text-3xl md:text-4xl font-black tracking-tight uppercase italic">
            <?php echo __('art_create_title'); ?>
        </h1>
        <button type="button" onclick="document.getElementById('aiModal').classList.remove('hidden')"
            class="w-full md:w-auto px-6 py-3 bg-primary-600 text-white rounded-xl font-black shadow-lg transition-all flex items-center justify-center gap-2">
            <i data-lucide="bot" class="w-5 h-5"></i> <?php echo __('art_btn_generate_content'); ?>
        </button>
    </div>

    <?php require ROOT_PATH . 'views/partials/ai_panel.php'; ?>

    <?php if (isset($error) && $error): ?>
        <div
            class="mb-6 p-4 bg-rose-50 dark:bg-rose-900/20 border border-rose-100 dark:border-rose-800 text-rose-700 dark:text-rose-400 rounded-2xl flex items-center gap-3">
            <i data-lucide="alert-circle" class="w-5 h-5"></i>
            <span class="font-bold text-sm"><?php echo $error; ?></span>
        </div>
    <?php endif; ?>

    <form action="<?php echo BASE_URL; ?>admin/articles/create" method="POST" enctype="multipart/form-data"
        class="bg-white dark:bg-zinc-900 p-6 sm:p-10 rounded-[2rem] md:rounded-[2.5rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 space-y-8">
        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
        <div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="md:col-span-2">
                    <label
                        class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('art_label_title'); ?>
                        *</label>
                    <input type="text" name="titulo" required placeholder="<?php echo __('art_placeholder_title'); ?>"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 transition-all">
                </div>
                <div>
                    <label
                        class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('art_status_label'); ?></label>
                    <select name="status"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 transition-all font-bold">
                        <option value="publicado" class="text-emerald-600"><?php echo __('art_status_published'); ?>
                        </option>
                        <option value="rascunho" class="text-slate-500"><?php echo __('art_status_draft'); ?>
                        </option>
                        <option value="revisao_pendente" class="text-amber-600">
                            <?php echo __('art_status_pending'); ?>
                        </option>
                        <option value="privado" class="text-rose-600"><?php echo __('art_status_private'); ?>
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('art_label_category'); ?>
                        *</label>
                    <select name="categoria_id" required
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 transition-all">
                        <option value=""><?php echo __('art_select_category'); ?></option>
                        <?php foreach ($categorias as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['nome']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <div class="flex justify-between items-center mb-2">
                        <label
                            class="block text-xs font-black uppercase text-slate-400"><?php echo __('art_label_tags'); ?></label>
                        <button type="button" onclick="generateAiTags()"
                            class="text-[10px] font-black uppercase text-primary-600 flex items-center gap-1">
                            <i data-lucide="sparkles" class="w-3 h-3"></i> <?php echo __('art_btn_suggest_tags'); ?>
                        </button>
                    </div>
                    <input type="text" id="tags" name="tags" placeholder="<?php echo __('art_placeholder_tags'); ?>"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 transition-all">
                </div>
            </div>

            <div class="mb-6">
                <div class="flex justify-between items-center mb-2">
                    <label
                        class="block text-xs font-black uppercase text-slate-400"><?php echo __('art_label_summary'); ?></label>
                    <button type="button" onclick="generateAiSummary()"
                        class="text-[10px] font-black uppercase text-primary-600 flex items-center gap-1">
                        <i data-lucide="sparkles" class="w-3 h-3"></i> <?php echo __('art_btn_generate_summary'); ?>
                    </button>
                </div>
                <textarea id="resumo" name="resumo" rows="3"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 transition-all"></textarea>
            </div>

            <div class="mb-6">
                <label
                    class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('art_label_content'); ?>
                    *</label>
                <textarea id="summernote" name="conteudo"></textarea>
            </div>

            <div class="mb-6">
                <label class="block text-xs font-black uppercase text-slate-400 mb-2">
                    Anexos (opcional — múltiplos arquivos permitidos; sem .php/.svg/.html)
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
</div>

<!-- Scripts do Summernote e AI -->
<?php require ROOT_PATH . 'views/partials/summernote_theme.php'; ?>

<script>
    $(document).ready(function () {
        $('#summernote').summernote({
            height: 450,
            tabsize: 2,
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
        function fixSummernoteColors() {
            $('.note-color-btn').each(function () {
                var color = $(this).attr('data-value');
                if (color) {
                    this.style.setProperty('background-color', color, 'important');
                }
            });
        }

        setTimeout(fixSummernoteColors, 500);
        $(document).on('click', '.note-color-btn', function () { setTimeout(fixSummernoteColors, 50); });
        $(document).on('click', 'button[data-original-title="Recent Color"], button[data-original-title="Color"]', function () { setTimeout(fixSummernoteColors, 50); });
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

    // Funções de IA (Gerar Tags, Resumo, etc) adaptadas para usar a nova estrutura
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

