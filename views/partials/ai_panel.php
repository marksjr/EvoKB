<?php
// Painel inline full-width de geração via IA (zero popup modal — GEMINI.md)
$aiPanelTitle = $aiPanelTitle ?? __('art_modal_title');
$aiPanelDesc = $aiPanelDesc ?? __('art_modal_desc');
$aiPanelPlaceholder = $aiPanelPlaceholder ?? __('art_modal_placeholder');
$aiPanelBtnText = $aiPanelBtnText ?? __('art_btn_magic');
?>
<div id="aiModal" class="hidden w-full mb-8 bg-white dark:bg-zinc-900 rounded-2xl shadow-sm p-6 ring-1 ring-primary-500/30 border border-slate-200 dark:border-zinc-800">
    <div class="flex justify-between items-center mb-3">
        <h3 class="text-lg font-black italic flex items-center gap-2 text-zinc-900 dark:text-white">
            <i data-lucide="sparkles" class="w-5 h-5 text-primary-600"></i> <?php echo htmlspecialchars($aiPanelTitle); ?>
        </h3>
        <button type="button" onclick="document.getElementById('aiModal').classList.add('hidden')"
            class="text-slate-400 hover:text-rose-500 transition-colors p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
    </div>

    <p class="text-sm text-slate-500 dark:text-slate-400 mb-3"><?php echo htmlspecialchars($aiPanelDesc); ?></p>

    <textarea id="aiPrompt" rows="5"
        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 transition-all font-medium text-sm leading-relaxed"
        placeholder="<?php echo htmlspecialchars($aiPanelPlaceholder); ?>"></textarea>

    <div class="flex justify-end gap-3 mt-4">
        <button type="button" onclick="document.getElementById('aiModal').classList.add('hidden')"
            class="px-5 py-2.5 rounded-xl font-bold text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all text-sm"><?php echo __('art_btn_cancel'); ?></button>
        <button type="button" id="btnGenerate" onclick="processAiGeneration()"
            class="px-6 py-2.5 bg-primary-600 text-white rounded-xl font-black shadow-lg shadow-primary-500/20 transition-all flex items-center justify-center gap-2 text-sm hover:opacity-95">
            <i data-lucide="sparkles" class="w-4 h-4"></i> <?php echo htmlspecialchars($aiPanelBtnText); ?>
        </button>
    </div>
</div>
<script>
    function toggleAiPanel() {
        const panel = document.getElementById('aiModal');
        if (!panel) return;
        panel.classList.toggle('hidden');
        if (!panel.classList.contains('hidden')) {
            panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            const promptEl = document.getElementById('aiPrompt');
            if (promptEl) promptEl.focus();
        }
    }
</script>
