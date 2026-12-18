<?php 
$extra_head = '
<script src="' . (defined('BASE_URL') ? BASE_URL : '/') . 'assets/vendor/sortablejs/Sortable.min.js"></script>
<style>
    .field-card { transition: all 0.2s ease; }
    .field-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
    .field-card.active { border-left: 4px solid var(--primary-color, #4f46e5); }
    .field-card.sortable-ghost { opacity: 0.4; background: #f1f5f9; }
    .sidebar-sticky { position: sticky; top: 2rem; }
    @media (max-width: 1024px) {
        .sidebar-sticky { position: static; }
    }
</style>
';
?>

<div class="w-full px-4 sm:px-6 lg:px-8 py-8 md:py-12">
    <div class="mb-6 flex items-center justify-between">
        <a href="<?php echo BASE_URL; ?>admin/forms" class="inline-flex items-center text-sm text-slate-500 transition-colors font-bold">
            <i data-lucide="arrow-left" class="w-4 h-4 mr-1"></i>
            <?php echo __('btn_back'); ?>
        </a>
        <button type="button" onclick="document.getElementById('aiModal').classList.remove('hidden')"
            class="px-6 py-3 bg-primary-600 text-white rounded-xl font-black shadow-lg transition-all flex items-center justify-center gap-2 text-sm hover:bg-primary-700">
            <i data-lucide="bot" class="w-5 h-5"></i> <?php echo __('form_ai_title'); ?>
        </button>
    </div>

    <?php if (isset($msg) && $msg): ?>
    <div class="bg-emerald-50 text-emerald-600 p-4 rounded-xl mb-6 border border-emerald-100 flex items-center text-sm font-bold">
        <i data-lucide="check-circle" class="w-5 h-5 mr-2"></i>
        <?php echo $msg; ?>
    </div>
    <?php endif; ?>

    <?php if (isset($erro) && $erro): ?>
    <div class="bg-rose-50 text-rose-600 p-4 rounded-xl mb-6 border border-rose-100 flex items-center text-sm font-bold">
        <i data-lucide="alert-triangle" class="w-5 h-5 mr-2"></i>
        <?php echo $erro; ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="mainForm" class="relative">
        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
        <textarea name="structure_json" id="structure_json" class="hidden"><?php echo htmlspecialchars($form['structure_json'] ?? ''); ?></textarea>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Center Column: Form Builder -->
            <div class="lg:col-span-8 space-y-6">
                
                <!-- Header Card (Title & Desc) -->
                <div class="bg-white dark:bg-zinc-900 rounded-2xl shadow-sm border-t-8 border-t-primary-600 border-x border-b border-slate-200 dark:border-slate-800 p-6 md:p-8">
                    <input type="text" name="title" required value="<?php echo htmlspecialchars($form['title'] ?? ''); ?>" 
                           class="w-full text-2xl md:text-3xl font-black bg-transparent border-b-2 border-transparent hover:border-slate-200 focus:border-primary-500 outline-none placeholder-slate-300 dark:placeholder-slate-700 pb-2 mb-2 transition-colors"
                           placeholder="<?php echo __('form_placeholder_title'); ?>">
                    
                    <div class="flex flex-col md:flex-row md:items-center gap-2 mb-4 text-xs text-slate-400">
                        <div class="flex items-center gap-2">
                            <i data-lucide="link" class="w-3 h-3"></i>
                            <span class="truncate max-w-[200px]"><?php echo BASE_URL; ?>form/</span>
                        </div>
                        <input type="text" name="slug" value="<?php echo htmlspecialchars($form['slug'] ?? ''); ?>" 
                               class="bg-transparent border-b border-transparent hover:border-slate-200 focus:border-primary-500 outline-none flex-1 font-mono py-1"
                               placeholder="<?php echo __('form_placeholder_slug'); ?>">
                    </div>
                    
                    <textarea name="description" rows="2" 
                              class="w-full bg-transparent border-b border-transparent hover:border-slate-200 focus:border-primary-500 outline-none text-slate-600 dark:text-slate-400 text-sm resize-none transition-colors"
                              placeholder="<?php echo __('form_placeholder_desc'); ?>"><?php echo htmlspecialchars($form['description'] ?? ''); ?></textarea>
                </div>

                <!-- Questions Container -->
                <div id="questions-container" class="space-y-4"></div>

                <!-- Add Button -->
                <div class="flex justify-center pt-4">
                    <button type="button" onclick="addQuestion()" class="group flex items-center justify-center w-12 h-12 bg-white dark:bg-slate-800 rounded-full shadow-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:scale-110 transition-all">
                        <i data-lucide="plus" class="w-6 h-6"></i>
                    </button>
                </div>
            </div>

            <!-- Sidebar: Settings & Actions -->
            <div class="lg:col-span-4 space-y-6">
                <div class="sidebar-sticky space-y-6">
                    <div class="bg-white dark:bg-zinc-900 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-800 p-6">
                        <h3 class="font-bold text-zinc-900 dark:text-white mb-4 flex items-center">
                            <i data-lucide="settings" class="w-4 h-4 mr-2"></i>
                            <?php echo __('form_settings'); ?>
                        </h3>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold uppercase text-slate-400 mb-1"><?php echo __('form_category'); ?></label>
                                <select name="category_id" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 text-sm">
                                    <option value=""><?php echo __('art_select_category'); ?></option>
                                    <?php foreach ($categories as $c): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo ($form['category_id'] == $c['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($c['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="flex items-center justify-between p-3 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700">
                                <div class="flex flex-col">
                                    <span class="text-xs font-bold text-slate-700 dark:text-slate-200"><?php echo __('form_require_login'); ?></span>
                                    <span class="text-[10px] text-slate-400"><?php echo __('form_require_login_desc'); ?></span>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="require_login" value="1" class="sr-only peer" <?php echo ($form['require_login']) ? 'checked' : ''; ?>>
                                    <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary-300 dark:peer-focus:ring-primary-800 rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-primary-600"></div>
                                </label>
                            </div>

                            <div class="flex items-center justify-between p-3 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700">
                                <div class="flex flex-col">
                                    <span class="text-xs font-bold text-slate-700 dark:text-slate-200"><?php echo __('form_limit_one'); ?></span>
                                    <span class="text-[10px] text-slate-400"><?php echo __('form_limit_one_desc'); ?></span>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="limit_one" value="1" class="sr-only peer" <?php echo ($form['limit_one']) ? 'checked' : ''; ?>>
                                    <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary-300 dark:peer-focus:ring-primary-800 rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-primary-600"></div>
                                </label>
                            </div>

                            <div class="space-y-1">
                                <label class="block text-[10px] font-black uppercase text-slate-400 tracking-widest px-1"><?php echo __('form_notif_emails'); ?></label>
                                <input type="text" name="notification_emails" value="<?php echo htmlspecialchars($form['notification_emails'] ?? ''); ?>" 
                                       class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 text-sm"
                                       placeholder="<?php echo __('form_placeholder_emails'); ?>">
                                <p class="text-[10px] text-slate-400 px-1 italic"><?php echo __('form_notif_emails_hint'); ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3">
                        <button type="submit" class="w-full px-6 py-3 bg-primary-600 text-white font-bold rounded-xl shadow-lg shadow-primary-500/20 transition-all flex justify-center items-center">
                            <i data-lucide="save" class="w-4 h-4 mr-2"></i>
                            <?php echo __('btn_save_changes'); ?>
                        </button>
                        
                        <a href="<?php echo BASE_URL; ?>form/<?php echo $form['slug']; ?>" target="_blank" class="w-full inline-flex justify-center items-center px-6 py-3 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700 transition-all">
                            <i data-lucide="eye" class="w-4 h-4 mr-2"></i>
                            <?php echo __('btn_view'); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php 
$extra_scripts = <<<'EOD'
<script>
    // Initial State
    let questions = [];
    const container = document.getElementById("questions-container");
    const jsonInput = document.getElementById("structure_json");

    // Load initial data
    try {
        const raw = jsonInput.value.trim();
        if(raw) questions = JSON.parse(raw);
    } catch(e) {
        questions = [];
    }

    // Initialize Sortable
    if (typeof Sortable !== "undefined") {
        new Sortable(container, {
            animation: 150,
            handle: ".drag-handle",
            ghostClass: "sortable-ghost",
            onEnd: function (evt) {
                const newQuestions = [];
                const items = container.querySelectorAll(".field-card");
                items.forEach(item => {
                    const oldIndex = parseInt(item.getAttribute("data-index"));
                    newQuestions.push(questions[oldIndex]);
                });
                questions = newQuestions;
                render();
            }
        });
    }

    // Render
    function render() {
        container.innerHTML = "";
        questions.forEach((q, index) => {
            const el = document.createElement("div");
            el.className = "field-card bg-white dark:bg-zinc-900 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-800 p-6 relative group mb-4";
            el.setAttribute("data-index", index);
            
            el.innerHTML = `
                <!-- Drag Handle -->
                <div class="drag-handle absolute top-0 left-0 w-full h-4 cursor-move hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-t-2xl flex justify-center items-center opacity-0 group-hover:opacity-100 transition-opacity z-10">
                    <div class="w-8 h-1 bg-slate-300 rounded-full"></div>
                </div>

                <div class="flex flex-col md:flex-row gap-6 pt-2">
                    <!-- Left: Question & Type -->
                    <div class="flex-1 space-y-4">
                        <div class="flex gap-4">
                            <div class="flex-1 bg-slate-50 dark:bg-slate-800/50 p-2 rounded-lg border-b-2 border-transparent focus-within:border-primary-500 transition-colors">
                                <input type="text" value="${escapeHtml(q.label)}" 
                                    oninput="updateField(${index}, 'label', this.value)"
                                    class="w-full bg-transparent outline-none text-zinc-900 dark:text-white font-medium placeholder-slate-400"
                                    placeholder="Pergunta">
                            </div>
                            
                            <div class="w-1/3 min-w-[150px]">
                                <select onchange="updateField(${index}, 'type', this.value)" 
                                    class="w-full h-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-primary-500">
                                    <option value="text" ${q.type === 'text' ? 'selected' : ''}>Texto Curto</option>
                                    <option value="textarea" ${q.type === 'textarea' ? 'selected' : ''}>Parágrafo</option>
                                    <option value="radio" ${q.type === 'radio' ? 'selected' : ''}>Múltipla Escolha</option>
                                    <option value="checkboxes" ${q.type === 'checkboxes' ? 'selected' : ''}>Caixas de Seleção</option>
                                    <option value="select" ${q.type === 'select' ? 'selected' : ''}>Lista Suspensa</option>
                                    <option value="file" ${q.type === 'file' ? 'selected' : ''}>Upload de Arquivo</option>
                                    <option value="multifile" ${q.type === 'multifile' ? 'selected' : ''}>Multi Upload de Arquivos</option>
                                    <option value="date" ${q.type === 'date' ? 'selected' : ''}>Data</option>
                                    <option value="time" ${q.type === 'time' ? 'selected' : ''}>Hora</option>
                                    <option value="datetime" ${q.type === 'datetime' ? 'selected' : ''}>Data e Hora</option>
                                    <option value="email" ${q.type === 'email' ? 'selected' : ''}>E-mail</option>
                                    <option value="checkbox" ${q.type === 'checkbox' ? 'selected' : ''}>Confirmação</option>
                                </select>
                            </div>
                        </div>

                        <!-- Dynamic Content based on Type -->
                        <div class="pl-2">
                            ${renderTypeSpecifics(q, index)}
                        </div>
                    </div>

                    <!-- Right/Bottom: Actions -->
                    <div class="flex md:flex-col justify-between items-center border-t md:border-t-0 md:border-l border-slate-100 dark:border-slate-800 pt-4 md:pt-0 md:pl-4 gap-4">
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="duplicateQuestion(${index})" class="p-2 text-slate-400 rounded-full dark:/20 transition-colors">
                                <i data-lucide="copy" class="w-5 h-5"></i>
                            </button>
                            <button type="button" onclick="removeQuestion(${index})" class="p-2 text-slate-400 hover:text-rose-500 rounded-full hover:bg-rose-50 dark:hover:bg-rose-900/20 transition-colors">
                                <i data-lucide="trash-2" class="w-5 h-5"></i>
                            </button>
                        </div>
                        
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold uppercase text-slate-400">Obrigatória</span>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" class="sr-only peer" 
                                    onchange="updateField(${index}, 'required', this.checked)"
                                    ${q.required ? 'checked' : ''}>
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary-300 dark:peer-focus:ring-primary-800 rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-primary-600"></div>
                            </label>
                        </div>
                    </div>
                </div>
            `;
            container.appendChild(el);
        });
        
        // Refresh icons
        if (typeof lucide !== "undefined") lucide.createIcons();
        // Update hidden input
        jsonInput.value = JSON.stringify(questions);
    }

    function removeQuestion(index) {
        if(confirm("Excluir esta pergunta?")) {
            questions.splice(index, 1);
            render();
        }
    }

    function renderTypeSpecifics(q, index) {
        if (q.type === "text") {
            return `
                <div class="space-y-3">
                    <div class="text-sm text-slate-400 border-b border-dotted border-slate-300 py-2 w-1/2">Resposta de texto curto</div>
                    <div class="flex flex-col">
                        <label class="text-xs font-bold uppercase text-slate-400 mb-1">Máscara de Entrada</label>
                        <input type="text" value="${escapeHtml(q.mask || "")}" 
                            oninput="updateField(${index}, 'mask', this.value)"
                            class="w-full md:w-2/3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-primary-500 font-mono"
                            placeholder="Ex: (00) 00000-0000">
                        <p class="text-[10px] text-slate-400 mt-1">Use '0' para números e 'A' para letras.</p>
                    </div>
                </div>
            `;
        }
        if (q.type === "textarea") {
            return '<div class="text-sm text-slate-400 border-b border-dotted border-slate-300 py-2 w-full">Resposta de parágrafo longo</div>';
        }
        if (q.type === "email") {
            return '<div class="text-sm text-slate-400 border-b border-dotted border-slate-300 py-2 w-1/2">O sistema validará o formato de e-mail</div>';
        }
        if (q.type === "date") {
            return '<div class="flex items-center gap-2 text-sm text-slate-400 border-b border-dotted border-slate-300 py-2 w-1/2"><i data-lucide="calendar" class="w-4 h-4"></i> Campo de data padrão</div>';
        }
        if (q.type === "time") {
            return '<div class="flex items-center gap-2 text-sm text-slate-400 border-b border-dotted border-slate-300 py-2 w-1/2"><i data-lucide="clock" class="w-4 h-4"></i> Campo de hora padrão</div>';
        }
        if (q.type === "datetime") {
            return '<div class="flex items-center gap-2 text-sm text-slate-400 border-b border-dotted border-slate-300 py-2 w-1/2"><i data-lucide="calendar-clock" class="w-4 h-4"></i> Campo de data e hora combinados</div>';
        }
        if (q.type === "file") {
            return '<div class="flex items-center gap-2 text-sm text-slate-400 border-b border-dotted border-slate-300 py-2 w-1/2"><i data-lucide="upload-cloud" class="w-4 h-4"></i> Upload de arquivos</div>';
        }
        if (q.type === "multifile") {
            return '<div class="flex items-center gap-2 text-sm text-slate-400 border-b border-dotted border-slate-300 py-2 w-1/2"><i data-lucide="files" class="w-4 h-4"></i> Upload de múltiplos arquivos (Max 10MB por arquivo)</div>';
        }
        if (q.type === "checkbox") {
             return '<div class="flex items-center gap-2 text-sm text-slate-500"><i data-lucide="check-square" class="w-4 h-4"></i> Caixa única de confirmação (Termos, etc)</div>';
        }
        
        if (["select", "radio", "checkboxes"].includes(q.type)) {
            const options = q.options || [];
            let icon = "circle";
            if (q.type === "checkboxes") icon = "square";
            if (q.type === "select") icon = "list";
            
            let html = '<div class="space-y-2">';
            options.forEach((opt, optIndex) => {
                html += `
                    <div class="flex items-center gap-2 group">
                        <i data-lucide="${icon}" class="w-3 h-3 text-slate-300"></i>
                        <input type="text" value="${escapeHtml(opt)}" 
                            onchange="updateOption(${index}, ${optIndex}, this.value)"
                            class="flex-1 bg-transparent border-b border-transparent hover:border-slate-200 focus:border-primary-500 outline-none text-sm py-1 transition-colors"
                            placeholder="Opção ${optIndex + 1}">
                        <button type="button" onclick="removeOption(${index}, ${optIndex})" class="opacity-0 group-hover:opacity-100 text-slate-300 hover:text-rose-500">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                `;
            });
            html += `
                <div class="flex items-center gap-2 mt-2">
                    <i data-lucide="${icon}" class="w-3 h-3 text-slate-300"></i>
                    <button type="button" onclick="addOption(${index})" class="text-sm text-slate-400 ">Adicionar Opção</button>
                </div>
            </div>`;
            return html;
        }
        return "";
    }

    function addQuestion() {
        questions.push({ label: "", type: "text", required: false });
        render();
    }

    function duplicateQuestion(index) {
        const newQuestion = JSON.parse(JSON.stringify(questions[index]));
        questions.splice(index + 1, 0, newQuestion);
        render();
    }

    function removeQuestion(index) {
        if(confirm("Excluir esta pergunta?")) {
            questions.splice(index, 1);
            render();
        }
    }

    function updateField(index, key, value) {
        questions[index][key] = value;
        if (key === "type" && ["select", "radio", "checkboxes"].includes(value) && !questions[index].options) {
            questions[index].options = ["Opção 1"];
        }
        jsonInput.value = JSON.stringify(questions);
        if (key === "type") render();
    }

    function addOption(qIndex) {
        if (!questions[qIndex].options) questions[qIndex].options = [];
        questions[qIndex].options.push(`Opção ${questions[qIndex].options.length + 1}`);
        render();
    }

    function updateOption(qIndex, optIndex, value) {
        questions[qIndex].options[optIndex] = value;
        jsonInput.value = JSON.stringify(questions);
    }

    function removeOption(qIndex, optIndex) {
        questions[qIndex].options.splice(optIndex, 1);
        render();
    }

    function escapeHtml(text) {
        if (!text) return "";
        return text
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    render();
</script>
EOD;
?>
<script>
    async function processAiGeneration() {
        const prompt = document.getElementById('aiPrompt').value.trim();
        if (!prompt) {
            alert("<?php echo __('form_ai_prompt_empty'); ?>");
            return;
        }

        const btn = document.getElementById('btnGenerate');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> <?php echo __('art_btn_generating'); ?>';
        if (typeof lucide !== "undefined") lucide.createIcons();

        try {
            const baseUrl = document.querySelector('a[href*="admin/forms"]').getAttribute('href').split('admin/forms')[0];
            const fetchUrl = baseUrl + "api/generate-form";
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const response = await fetch(fetchUrl, {
                method: "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-Token": csrfMeta ? csrfMeta.content : "" },
                body: JSON.stringify({ prompt: prompt, csrf_token: csrfMeta ? csrfMeta.content : "" })
            });
            const textResponse = await response.text();
            let data;
            try {
                data = JSON.parse(textResponse);
            } catch (err) {
                console.error("Erro ao fazer parse do JSON: ", textResponse);
                alert("<?php echo __('art_alert_connection_error'); ?>");
                return;
            }
            if (data.error) {
                if (data.debug_raw) console.error("AI Debug:", data.debug_raw);
                alert("<?php echo __('form_ai_error'); ?> " + data.error);
            } else if (Array.isArray(data)) {
                if (questions.length > 0 && !confirm("Isso substituirá as perguntas atuais. Continuar?")) {
                    return;
                }
                questions = data;
                render();
                document.getElementById('aiModal').classList.add('hidden');
                document.getElementById('aiPrompt').value = '';
            } else {
                alert("<?php echo __('form_ai_error'); ?> Resposta inesperada.");
            }
        } catch (e) {
            console.error(e);
            alert("<?php echo __('art_alert_connection_error'); ?>");
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
            if (typeof lucide !== "undefined") lucide.createIcons();
        }
    }
</script>

<div class="w-full px-4 sm:px-6 lg:px-8">
<?php
$aiPanelTitle = __('form_ai_title');
$aiPanelDesc = __('art_modal_desc');
$aiPanelPlaceholder = __('form_ai_placeholder');
$aiPanelBtnText = __('form_ai_btn');
require ROOT_PATH . 'views/partials/ai_panel.php';
?>
</div>
