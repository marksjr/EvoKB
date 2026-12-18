<script>
    // --- AI Generation Logic ---
    let currentTargetEditor = null;

    function openAiModal(target) {
        currentTargetEditor = target;
        const panel = document.getElementById('aiModal');
        if (panel) {
            panel.classList.remove('hidden');
            panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    async function processAiGeneration() {
        const prompt = document.getElementById('aiPrompt').value;
        if (prompt.length < 5) { alert("<?php echo __('art_alert_prompt_empty'); ?>"); return; }

        const btn = document.getElementById('btnGenerate');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 animate-spin"></i> <?php echo __('art_btn_generating'); ?>';
        if (typeof lucide !== 'undefined') lucide.createIcons();

        try {
            const formData = new FormData();
            formData.append('prompt', prompt);
            formData.append('csrf_token', '<?php echo gerarCsrfToken(); ?>');
            const response = await fetch('<?php echo BASE_URL; ?>api/generate-content', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.success) {
                if (currentTargetEditor === 'summernote') {
                    if (data.title) document.querySelector('input[name="titulo"]').value = data.title;
                    $('#summernote').summernote('code', data.content);
                } else {
                    const el = currentTargetEditor instanceof HTMLElement ? currentTargetEditor : $(currentTargetEditor)[0];
                    const row = el.closest('.accordion-row');
                    if (row) {
                        if (data.title) row.querySelector('input[name="accordion_titulos[]"]').value = data.title;
                        $(row.querySelector('.accordion-editor')).summernote('code', data.content);
                    }
                }
                document.getElementById('aiModal').classList.add('hidden');
                document.getElementById('aiPrompt').value = '';
            } else {
                alert("<?php echo __('art_alert_ai_error'); ?>\n" + (data.error || ""));
            }
        } catch (e) {
            alert("<?php echo __('art_alert_connection_error'); ?>");
        }

        btn.disabled = false;
        btn.innerHTML = originalText;
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }
</script>
