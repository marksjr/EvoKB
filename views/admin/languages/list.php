<div class="w-full px-4 sm:px-6 lg:px-8 py-8 md:py-12">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-8 md:mb-10">
        <div>
            <h1 class="text-3xl md:text-4xl font-black tracking-tighter uppercase italic"><?php echo __('lang_manage_title'); ?>
            </h1>
            <p class="text-slate-500 italic mt-2"><?php echo __('lang_manage_subtitle'); ?></p>
        </div>
        <button onclick="document.getElementById('modalAdd').classList.remove('hidden')"
            class="w-full md:w-auto inline-flex items-center justify-center px-6 py-3 bg-primary-600 text-white rounded-xl text-sm font-black shadow-lg transition-all">
            <i data-lucide="plus-circle" class="w-4 h-4 mr-2"></i> <?php echo __('lang_new_btn'); ?>
        </button>
    </div>

    <?php if (isset($_GET['msg'])): 
        $statusMsg = '';
        if ($_GET['msg'] == 'padrao_atualizado') $statusMsg = __('msg_lang_updated');
        if ($_GET['msg'] == 'idioma_excluido') $statusMsg = __('msg_lang_deleted');
        if ($_GET['msg'] == 'criado') $statusMsg = "Idioma adicionado com sucesso!";
    ?>
        <div class="mb-8 p-4 bg-emerald-500 text-white rounded-2xl flex items-center gap-3 font-bold shadow-lg shadow-emerald-500/20">
            <i data-lucide="check-circle" class="w-5 h-5"></i> <?php echo htmlspecialchars($statusMsg); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['erro'])): 
        $erro = '';
        if ($_GET['erro'] == 'nao_pode_excluir_padrao') $erro = __('err_lang_delete_default');
        if ($_GET['erro'] == 'erro_ao_criar') $erro = "Erro ao adicionar idioma.";
    ?>
        <div class="mb-8 p-4 bg-rose-500 text-white rounded-2xl flex items-center gap-3 font-bold shadow-lg shadow-rose-500/20">
            <i data-lucide="alert-circle" class="w-5 h-5"></i> <?php echo htmlspecialchars($erro); ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        <?php foreach ($idiomas as $idm): ?>
            <div
                class="bg-white dark:bg-zinc-900 p-8 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 border-none flex flex-col justify-between group hover:ring-primary-500 transition-all">
                <div class="flex items-center justify-between mb-6">
                    <div
                        class="w-14 h-14 rounded-2xl bg-slate-50 dark:bg-slate-800 flex items-center justify-center text-primary-600 font-black text-xl shadow-inner">
                        <?php echo strtoupper(substr(htmlspecialchars($idm['codigo']), 0, 2)); ?>
                    </div>
                    <?php if ($idm['padrao']): ?>
                        <span
                            class="text-[10px] bg-primary-500 text-white px-3 py-1.5 rounded-full font-black uppercase tracking-tighter shadow-lg shadow-primary-500/20 flex items-center gap-1.5">
                            <i data-lucide="star" class="w-3 h-3 fill-current"></i> <?php echo __('lang_default_badge'); ?>
                        </span>
                    <?php else: ?>
                        <form method="POST" action="<?php echo BASE_URL; ?>admin/languages/set-default" class="inline">
                            <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                            <input type="hidden" name="code" value="<?php echo htmlspecialchars($idm['codigo'], ENT_QUOTES, 'UTF-8'); ?>">
                            <button type="submit"
                                class="text-[9px] font-black uppercase text-slate-400 tracking-widest transition-colors flex items-center gap-1">
                                <i data-lucide="circle" class="w-3 h-3"></i> <?php echo __('lang_set_default'); ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="mb-8">
                    <h3 class="font-black text-2xl tracking-tight"><?php echo htmlspecialchars($idm['nome']); ?></h3>
                    <p class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] mt-1">
                        <?php echo htmlspecialchars($idm['codigo']); ?>
                    </p>
                </div>

                <div class="grid <?php echo !$idm['padrao'] ? 'grid-cols-2' : 'grid-cols-1'; ?> gap-3">
                    <a href="<?php echo BASE_URL; ?>admin/languages/translate?code=<?php echo $idm['codigo']; ?>"
                        class="flex items-center justify-center gap-2 py-3 bg-slate-50 dark:bg-slate-800 rounded-xl text-[10px] font-black uppercase tracking-widest hover:text-white transition-all">
                        <i data-lucide="languages" class="w-3.5 h-3.5"></i> <?php echo __('lang_translate_btn'); ?>
                    </a>
                    <?php if (!$idm['padrao']): ?>
                        <button onclick="confirmarExclusao('<?php echo $idm['codigo']; ?>', '<?php echo $idm['nome']; ?>')"
                            class="flex items-center justify-center gap-2 py-3 bg-rose-50/50 dark:bg-rose-900/20 rounded-xl text-[10px] font-black uppercase tracking-widest text-rose-600 hover:bg-rose-600 hover:text-white transition-all border border-rose-100 dark:border-rose-800/50">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> <?php echo __('btn_delete'); ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Painel Inline Full-Width Novo Idioma (Zero Popup — GEMINI.md) -->
    <div id="modalAdd"
        class="hidden mt-8 bg-white dark:bg-zinc-900 w-full rounded-3xl shadow-sm p-6 md:p-8 ring-1 ring-primary-500/30 border border-slate-200 dark:border-zinc-800 text-left">
        <div class="flex justify-between items-center mb-2">
            <h2 class="text-2xl font-black tracking-tighter uppercase italic text-zinc-900 dark:text-white"><?php echo __('lang_modal_new'); ?>
            </h2>
            <div class="flex items-center gap-2">
                <button type="button" onclick="deduceLanguage()" class="text-primary-600 p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-zinc-800"
                    title="IA: Completar dados">
                    <i data-lucide="sparkles" class="w-5 h-5"></i>
                </button>
                <button type="button" onclick="document.getElementById('modalAdd').classList.add('hidden')" class="text-slate-400 hover:text-rose-500 p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-zinc-800">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
        </div>
        <p class="text-slate-500 text-sm mb-6 italic"><?php echo __('lang_modal_subtitle'); ?></p>

        <form id="formAddLang" method="POST" action="<?php echo BASE_URL; ?>admin/languages/create" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
            <div class="space-y-2">
                <label class="text-[10px] font-black uppercase tracking-widest text-slate-400 ml-1"><?php echo __('lang_label_name'); ?></label>
                <div class="relative">
                    <i data-lucide="globe" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400"></i>
                    <input type="text" id="langName" name="nome" placeholder="Ex: English (US)" required
                        class="w-full pl-12 pr-4 py-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 outline-none focus:ring-2 focus:ring-primary-500 font-bold transition-all">
                </div>
            </div>
            <div class="space-y-2">
                <label class="text-[10px] font-black uppercase tracking-widest text-slate-400 ml-1"><?php echo __('lang_label_code'); ?></label>
                <div class="relative">
                    <i data-lucide="file-code" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400"></i>
                    <input type="text" id="langCode" name="codigo" placeholder="Ex: en" required pattern="[a-zA-Z0-9_-]{2,10}"
                        class="w-full pl-12 pr-4 py-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 outline-none focus:ring-2 focus:ring-primary-500 font-bold transition-all">
                </div>
            </div>
            <div class="flex gap-3">
                <button type="button" onclick="document.getElementById('modalAdd').classList.add('hidden')"
                    class="flex-1 py-3.5 rounded-2xl font-black uppercase text-xs tracking-widest text-slate-500 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition-all flex items-center justify-center gap-2">
                    <i data-lucide="x" class="w-4 h-4"></i> <?php echo __('btn_cancel'); ?>
                </button>
                <button type="submit"
                    class="flex-1 py-3.5 bg-primary-600 text-white rounded-2xl font-black uppercase text-xs tracking-widest shadow-lg shadow-primary-500/20 transition-all flex items-center justify-center gap-2">
                    <i data-lucide="check" class="w-4 h-4"></i> <?php echo __('btn_create'); ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    async function deduceLanguage() {
        const nameInput = document.getElementById('langName');
        const codeInput = document.getElementById('langCode');
        const input = nameInput.value || codeInput.value;

        if (!input) {
            alert("Digite o nome ou o código do idioma para a IA deduzir.");
            return;
        }

        const originalVal = nameInput.value;
        nameInput.disabled = true;

        try {
            const formData = new FormData();
            formData.append('prompt', "Deduza os dados deste idioma: '" + input + "'. Retorne APENAS um JSON válido com as chaves 'name' (Nome completo em português) e 'code' (código ISO de 2 letras). Ex: {'name': 'Inglês', 'code': 'en'}.");
            formData.append('csrf_token', '<?php echo gerarCsrfToken(); ?>');

            const response = await fetch('<?php echo BASE_URL; ?>api/generate-content', {
                method: 'POST',
                body: formData
            });
            
            const res = await response.json();
            if (res.success && res.content) {
                let json = null;
                
                // Tentar pegar do objeto já decodificado se a API conseguiu
                if (res.name && res.code) {
                    json = { name: res.name, code: res.code };
                } else {
                    // Senão tentar extrair do content string
                    const cleanText = res.content.trim();
                    const first = cleanText.indexOf('{');
                    const last = cleanText.lastIndexOf('}');
                    if (first !== -1 && last !== -1) {
                        try {
                            json = JSON.parse(cleanText.substring(first, last + 1));
                        } catch(e) { console.error("Erro parse JSON interno", e); }
                    }
                }

                if (json && json.name && json.code) {
                    nameInput.value = json.name;
                    codeInput.value = json.code;
                } else {
                    console.warn("IA não retornou formato esperado:", res.content);
                }
            }
        } catch (e) {
            console.error("Erro na dedução:", e);
        }
        nameInput.disabled = false;
    }

    function confirmarExclusao(codigo, nome) {
        let msg = <?php echo json_encode(__('lang_confirm_delete_js')); ?>;
        msg = msg.replace(':nome', nome).replace(':codigo', codigo);
        if (confirm(msg)) {
            if (window.submitPostAction) {
                window.submitPostAction("<?php echo BASE_URL; ?>admin/languages/delete", { code: codigo });
            }
        }
    }
</script>

