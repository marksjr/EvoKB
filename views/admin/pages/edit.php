<?php
use Core\Database;
$db = Database::getInstance();
?>
<div class="w-full px-4 py-8 md:py-12">
    <div class="flex justify-between items-center mb-8">
        <h1 class="text-3xl md:text-4xl font-black tracking-tight italic uppercase"><?php echo __('btn_edit_page'); ?>
        </h1>
        <a href="<?php echo BASE_URL; ?>admin/pages"
            class="text-sm font-semibold text-primary-600 flex items-center gap-2">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> <?php echo __('btn_back'); ?>
        </a>
    </div>

    <?php require ROOT_PATH . 'views/partials/ai_panel.php'; ?>

    <form method="POST" action="<?php echo BASE_URL; ?>admin/pages/edit?id=<?php echo $pagina['id']; ?>"
        class="bg-white dark:bg-zinc-900 p-6 md:p-10 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 space-y-8">
        <input type="hidden" name="id" value="<?php echo $pagina['id']; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="md:col-span-1">
                <label
                    class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('art_label_title'); ?>
                    *</label>
                <input type="text" name="titulo" id="titulo" value="<?php echo htmlspecialchars($pagina['titulo']); ?>"
                    required
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 transition-all font-bold text-zinc-900 dark:text-white">
            </div>

            <div>
                <label
                    class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('page_type_label'); ?></label>
                <select id="tipo" name="tipo"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 transition-all font-bold text-zinc-900 dark:text-white">
                    <option value="conteudo" <?php echo $pagina['tipo'] == 'conteudo' ? 'selected' : ''; ?>>
                        <?php echo __('page_type_normal_desc'); ?>
                    </option>
                    <option value="links" <?php echo $pagina['tipo'] == 'links' ? 'selected' : ''; ?>>
                        <?php echo __('page_type_links_desc'); ?>
                    </option>
                    <option value="accordion" <?php echo $pagina['tipo'] == 'accordion' ? 'selected' : ''; ?>>
                        <?php echo __('page_type_accordion_desc'); ?>
                    </option>
                </select>
            </div>

            <div>
                <label
                    class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('status_label'); ?></label>
                <select name="status"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 transition-all font-bold">
                    <option value="publicado" <?php echo ($pagina['status'] ?? ($pagina['ativa'] ? 'publicado' : 'rascunho')) == 'publicado' ? 'selected' : ''; ?> class="text-emerald-600">
                        <?php echo __('status_published'); ?>
                    </option>
                    <option value="rascunho" <?php echo ($pagina['status'] ?? ($pagina['ativa'] ? 'publicado' : 'rascunho')) == 'rascunho' ? 'selected' : ''; ?> class="text-slate-500">
                        <?php echo __('status_draft'); ?>
                    </option>
                    <option value="revisao_pendente" <?php echo ($pagina['status'] ?? '') == 'revisao_pendente' ? 'selected' : ''; ?> class="text-amber-600"><?php echo __('status_pending'); ?></option>
                    <option value="privado" <?php echo ($pagina['status'] ?? ($pagina['ativa'] ? 'publicado' : 'rascunho')) == 'privado' ? 'selected' : ''; ?> class="text-rose-600">
                        <?php echo __('status_private'); ?>
                    </option>
                </select>
            </div>
        </div>

        <div>
            <label
                class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('art_label_slug'); ?></label>
            <input type="text" name="slug" id="slug" value="<?php echo htmlspecialchars($pagina['slug']); ?>"
                placeholder="<?php echo __('art_placeholder_slug'); ?>"
                class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 transition-all text-zinc-900 dark:text-white">
        </div>

        <!-- Conteúdo Normal -->
        <div id="container-conteudo" class="<?php echo ($pagina['tipo'] != 'conteudo') ? 'hidden' : ''; ?> space-y-4">
            <div class="flex justify-between items-center">
                <label for="summernote"
                    class="block text-xs font-black uppercase text-slate-400"><?php echo __('page_content'); ?>
                    *</label>
                <button type="button" onclick="openAiModal('summernote')"
                    class="text-[10px] font-black uppercase text-primary-600 flex items-center gap-1">
                    <i data-lucide="sparkles" class="w-3 h-3"></i> <?php echo __('art_btn_magic'); ?>
                </button>
            </div>
            <textarea id="summernote" name="conteudo"><?php echo htmlspecialchars($pagina['conteudo']); ?></textarea>
        </div>

        <!-- Container Links -->
        <div id="container-links" class="<?php echo ($pagina['tipo'] != 'links') ? 'hidden' : ''; ?> space-y-6">
            <div class="flex justify-between items-center bg-slate-100 dark:bg-slate-800 p-4 rounded-xl">
                <h3 class="font-bold text-slate-800 dark:text-white uppercase tracking-widest text-xs">
                    <?php echo __('page_structure_links'); ?>
                </h3>
                <button type="button" onclick="adicionarCategoria()"
                    class="bg-primary-600 text-white px-4 py-2 rounded-lg font-bold text-xs flex items-center gap-2 transition-all shadow-lg shadow-primary-500/20 uppercase tracking-widest">
                    <i data-lucide="plus" class="w-4 h-4"></i> <?php echo __('btn_add_category'); ?>
                </button>
            </div>
            <div id="lista-categorias" class="space-y-6">
                <?php
                if ($pagina['tipo'] == 'links'):
                    $stmtLinks = $db->prepare("SELECT * FROM links WHERE pagina_id = :pid ORDER BY ordem ASC");
                    $stmtLinks->execute([':pid' => $pagina['id']]);
                    $links = $stmtLinks->fetchAll(\PDO::FETCH_ASSOC);

                    $linksAgrupados = [];
                    foreach ($links as $l) {
                        $cat = $l['categoria'] ?: '';
                        $linksAgrupados[$cat][] = $l;
                    }

                    foreach ($linksAgrupados as $catNome => $itens): ?>
                        <div
                            class="categoria-item bg-slate-50/50 dark:bg-slate-800/30 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 space-y-4">
                            <div
                                class="flex items-center gap-4 border-b dark:border-slate-800 pb-4 categoria-handle cursor-move">
                                <i data-lucide="grip-vertical" class="w-5 h-5 text-slate-300"></i>
                                <div class="flex-1">
                                    <input type="text" oninput="atualizarLinksCategoria(this)"
                                        value="<?php echo htmlspecialchars($catNome); ?>"
                                        placeholder="<?php echo __('page_category_links_placeholder'); ?>"
                                        class="categoria-titulo w-full px-4 py-2 rounded-xl bg-white dark:bg-zinc-900 border dark:border-slate-700 outline-none font-bold text-sm text-zinc-900 dark:text-white">
                                </div>
                                <button type="button" onclick="this.closest('.categoria-item').remove()"
                                    class="p-2 text-rose-500 hover:bg-rose-50 rounded-lg transition-all"><i
                                        data-lucide="trash-2" class="w-4 h-4"></i></button>
                            </div>
                            <div class="links-container space-y-3 min-h-[10px]">
                                <?php foreach ($itens as $item): ?>
                                    <div
                                        class="link-row flex flex-wrap md:flex-nowrap gap-3 p-3 bg-white dark:bg-zinc-900 rounded-xl border dark:border-slate-800 items-end shadow-sm">
                                        <input type="hidden" name="link_categorias[]"
                                            value="<?php echo htmlspecialchars($catNome); ?>">
                                        <div class="w-40">
                                            <label
                                                class="block text-[10px] font-bold uppercase text-slate-400 mb-1"><?php echo __('page_icon_label'); ?></label>
                                            <select name="link_icons[]"
                                                class="w-full px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800 border dark:border-slate-700 text-xs icon-select text-zinc-900 dark:text-white outline-none"
                                                data-selected="<?php echo $item['icon']; ?>"></select>
                                        </div>
                                        <div class="flex-1 min-w-[150px]">
                                            <label
                                                class="block text-[10px] font-bold uppercase text-slate-400 mb-1"><?php echo __('page_btn_title_label'); ?></label>
                                            <input type="text" name="link_titulos[]" required
                                                value="<?php echo htmlspecialchars($item['titulo']); ?>"
                                                class="w-full px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800 border dark:border-slate-700 text-xs outline-none text-zinc-900 dark:text-white font-bold">
                                        </div>
                                        <div class="flex-1 min-w-[200px]">
                                            <label
                                                class="block text-[10px] font-bold uppercase text-slate-400 mb-1"><?php echo __('page_url_label'); ?></label>
                                            <input type="url" name="link_urls[]" required
                                                value="<?php echo htmlspecialchars($item['url']); ?>"
                                                class="w-full px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800 border dark:border-slate-700 text-xs outline-none text-zinc-900 dark:text-white">
                                        </div>
                                        <div class="w-32">
                                            <label
                                                class="block text-[10px] font-bold uppercase text-slate-400 mb-1"><?php echo __('page_target_label'); ?></label>
                                            <select name="link_targets[]"
                                                class="w-full px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800 border dark:border-slate-700 text-xs text-zinc-900 dark:text-white outline-none">
                                                <option value="_self" <?php echo $item['target'] == '_self' ? 'selected' : ''; ?>>
                                                    <?php echo __('page_target_self'); ?>
                                                </option>
                                                <option value="_blank" <?php echo $item['target'] == '_blank' ? 'selected' : ''; ?>>
                                                    <?php echo __('page_target_blank'); ?>
                                                </option>
                                            </select>
                                        </div>
                                        <button type="button" onclick="this.parentElement.remove()"
                                            class="p-2 text-rose-500 mb-1 hover:bg-rose-50 rounded-lg transition-all"><i
                                                data-lucide="x" class="w-4 h-4"></i></button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" onclick="adicionarLink(this)"
                                class="w-full py-2 border-2 border-dashed border-slate-200 dark:border-slate-800 rounded-xl text-slate-400 transition-all font-semibold text-xs uppercase hover:border-primary-500 hover:text-primary-500">+
                                <?php echo __('page_btn_add_link'); ?></button>
                        </div>
                    <?php endforeach;
                endif; ?>
            </div>
        </div>

        <!-- Container Accordion -->
        <div id="container-accordions"
            class="<?php echo ($pagina['tipo'] != 'accordion') ? 'hidden' : ''; ?> space-y-6">
            <div class="flex justify-between items-center bg-slate-100 dark:bg-slate-800 p-4 rounded-xl">
                <h3 class="font-bold text-slate-800 dark:text-white uppercase tracking-widest text-xs">
                    <?php echo __('page_structure_accordion'); ?>
                </h3>
                <button type="button" onclick="adicionarCategoriaAccordion()"
                    class="bg-primary-600 text-white px-4 py-2 rounded-lg font-bold text-xs flex items-center gap-2 transition-all shadow-lg shadow-primary-500/20 uppercase tracking-widest">
                    <i data-lucide="plus" class="w-4 h-4"></i> <?php echo __('btn_add_category'); ?>
                </button>
            </div>
            <div id="lista-categorias-accordion" class="space-y-6">
                <?php
                if ($pagina['tipo'] == 'accordion'):
                    $stmtAcc = $db->prepare("SELECT * FROM accordions WHERE pagina_id = :pid ORDER BY ordem ASC");
                    $stmtAcc->execute([':pid' => $pagina['id']]);
                    $accordions = $stmtAcc->fetchAll(\PDO::FETCH_ASSOC);

                    $accAgrupados = [];
                    foreach ($accordions as $a) {
                        $cat = $a['categoria'] ?: '';
                        $accAgrupados[$cat][] = $a;
                    }

                    foreach ($accAgrupados as $catNome => $itens): ?>
                        <div
                            class="categoria-item bg-slate-50/50 dark:bg-slate-800/30 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 space-y-4">
                            <div
                                class="flex items-center gap-4 border-b dark:border-slate-800 pb-4 categoria-handle cursor-move">
                                <i data-lucide="grip-vertical" class="w-5 h-5 text-slate-300"></i>
                                <div class="flex-1">
                                    <input type="text" oninput="atualizarAccordionsCategoria(this)"
                                        value="<?php echo htmlspecialchars($catNome); ?>"
                                        placeholder="<?php echo __('page_category_accordion_placeholder'); ?>"
                                        class="categoria-titulo w-full px-4 py-2 rounded-xl bg-white dark:bg-zinc-900 border dark:border-slate-700 outline-none font-bold text-sm text-zinc-900 dark:text-white">
                                </div>
                                <button type="button" onclick="this.closest('.categoria-item').remove()"
                                    class="p-2 text-rose-500 hover:bg-rose-50 rounded-lg transition-all"><i
                                        data-lucide="trash-2" class="w-4 h-4"></i></button>
                            </div>
                            <div class="accordions-container space-y-4 min-h-[10px]">
                                <?php foreach ($itens as $item): ?>
                                    <div
                                        class="accordion-row p-4 bg-white dark:bg-zinc-900 rounded-xl border dark:border-slate-800 space-y-3 relative shadow-sm">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center gap-3">
                                                <div class="cursor-move text-slate-300"><i data-lucide="grip-vertical"
                                                        class="w-5 h-5"></i></div>
                                                <button type="button" onclick="toggleAccordionEdit(this)"
                                                    class="flex items-center gap-2 text-[10px] font-black uppercase text-primary-600 transition-all hover:text-primary-700">
                                                    <i data-lucide="chevron-down"
                                                        class="w-3 h-3 transform transition-transform duration-200"></i>
                                                    <?php echo __('page_item_minimize'); ?>
                                                </button>
                                            </div>
                                            <button type="button" onclick="this.closest('.accordion-row').remove()"
                                                class="text-rose-500 hover:bg-rose-50 p-1 rounded-lg transition-all"><i
                                                    data-lucide="x" class="w-4 h-4"></i></button>
                                        </div>
                                        <input type="hidden" name="accordion_categorias[]"
                                            value="<?php echo htmlspecialchars($catNome); ?>">
                                        <div class="accordion-edit-content">
                                            <div class="mb-4">
                                                <div class="flex justify-between items-center mb-1">
                                                    <label
                                                        class="block text-[10px] font-bold uppercase text-slate-400"><?php echo __('PAGE_ACCORDION_TITLE'); ?></label>
                                                </div>
                                                <input type="text" name="accordion_titulos[]" required
                                                    value="<?php echo htmlspecialchars($item['titulo']); ?>"
                                                    placeholder="<?php echo __('page_item_title_placeholder'); ?>"
                                                    class="w-full px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800 border dark:border-slate-700 text-xs outline-none font-bold text-zinc-900 dark:text-white">
                                            </div>
                                            <div>
                                                <div class="flex justify-between items-center mb-1">
                                                    <label
                                                        class="block text-[10px] font-bold uppercase text-slate-400"><?php echo __('page_content'); ?></label>
                                                    <button type="button" onclick="openAiModal(this)"
                                                        class="text-[9px] font-black uppercase text-primary-600 flex items-center gap-1 hover:text-primary-700">
                                                        <i data-lucide="sparkles" class="w-2.5 h-2.5"></i>
                                                        <?php echo __('art_btn_magic'); ?>
                                                    </button>
                                                </div>
                                                <textarea name="accordion_conteudos[]" required
                                                    class="accordion-editor"><?php echo htmlspecialchars($item['conteudo']); ?></textarea>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" onclick="adicionarAccordionItem(this)"
                                class="w-full py-2 border-2 border-dashed border-slate-200 dark:border-slate-800 rounded-xl text-slate-400 transition-all font-semibold text-xs uppercase hover:border-primary-500 hover:text-primary-500">+
                                <?php echo __('page_accordion_item_add'); ?></button>
                        </div>
                    <?php endforeach;
                endif; ?>
            </div>
        </div>

        <div class="flex gap-4 pt-6">
            <a href="<?php echo BASE_URL; ?>admin/pages"
                class="flex-1 py-4 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 font-black rounded-2xl text-center hover:bg-slate-200 transition-all uppercase tracking-widest text-xs"><?php echo __('btn_cancel') ?? 'Cancelar'; ?></a>
            <button type="submit"
                class="flex-[2] py-4 bg-primary-600 text-white font-black rounded-2xl shadow-lg transition-all uppercase tracking-widest text-xs"><?php echo __('profile_save_btn'); ?></button>
        </div>
    </form>
</div>

<!-- Scripts -->
<?php require ROOT_PATH . 'views/partials/summernote_theme.php'; ?>
<script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/sortablejs/Sortable.min.js"></script>

<script>
    const lang_category_links_placeholder = "<?php echo __('page_category_links_placeholder'); ?>";
    const lang_category_accordion_placeholder = "<?php echo __('page_category_accordion_placeholder'); ?>";
    const lang_add_link = "<?php echo __('page_btn_add_link'); ?>";
    const lang_add_item = "<?php echo __('page_btn_add_item'); ?>";
    const lang_item_minimize = "<?php echo __('page_item_minimize'); ?>";
    const lang_item_title_placeholder = "<?php echo __('page_item_title_placeholder'); ?>";
    const lang_title = "<?php echo __('list_title'); ?>";
    const lang_upload_error = "<?php echo __('page_upload_error'); ?>";
    const lang_content_placeholder = "<?php echo __('page_content_placeholder'); ?>";
    const lang_category_title = "<?php echo __('page_category_title'); ?>";
    const lang_icon_label = "<?php echo __('page_icon_label'); ?>";
    const lang_btn_title_label = "<?php echo __('page_btn_title_label'); ?>";
    const lang_url_label = "<?php echo __('page_url_label'); ?>";
    const lang_target_label = "<?php echo __('page_target_label'); ?>";
    const lang_target_self = "<?php echo __('page_target_self'); ?>";
    const lang_target_blank = "<?php echo __('page_target_blank'); ?>";
    const lang_saving = "<?php echo __('page_saving'); ?>";
    const lang_add_link_category = "<?php echo __('page_category_links_add'); ?>";
    const lang_add_item_accordion = "<?php echo __('page_accordion_item_add'); ?>";

    const availableIcons = {
        'link': "<?php echo __('icon_link'); ?>",
        'external-link': "<?php echo __('icon_external_link'); ?>",
        'document-text': "<?php echo __('icon_document_text'); ?>",
        'download': "<?php echo __('icon_download'); ?>",
        'mail': "<?php echo __('icon_mail'); ?>",
        'phone': "<?php echo __('icon_phone'); ?>",
        'whatsapp': "<?php echo __('icon_whatsapp'); ?>",
        'user': "<?php echo __('icon_user'); ?>",
        'users': "<?php echo __('icon_users'); ?>",
        'home': "<?php echo __('icon_home'); ?>",
        'calendar': "<?php echo __('icon_calendar'); ?>",
        'credit-card': "<?php echo __('icon_credit_card'); ?>",
        'chart-bar': "<?php echo __('icon_chart_bar'); ?>",
        'support': "<?php echo __('icon_support'); ?>",
        'lock': "<?php echo __('icon_lock'); ?>"
    };

    function getIconOptions(selected = '') {
        let options = '<option value=""><?php echo __('icon_none'); ?></option>';
        for (const [key, label] of Object.entries(availableIcons)) {
            options += `<option value="${key}" ${key === selected ? 'selected' : ''}>${label}</option>`;
        }
        return options;
    }

    function initSortable() {
        if (document.getElementById('lista-categorias')) {
            new Sortable(document.getElementById('lista-categorias'), { animation: 150, handle: '.categoria-handle', ghostClass: 'sortable-ghost' });
        }
        document.querySelectorAll('.links-container, .accordions-container').forEach(el => {
            new Sortable(el, { animation: 150, ghostClass: 'sortable-ghost' });
        });
    }

    function toggleAccordionEdit(btn) {
        const row = btn.closest('.accordion-row');
        const content = row.querySelector('.accordion-edit-content');
        if (content.classList.contains('hidden')) { content.classList.remove('hidden'); } else { content.classList.add('hidden'); }
    }

    function adicionarCategoria() {
        const container = document.getElementById('lista-categorias');
        const div = document.createElement('div');
        div.className = "categoria-item bg-slate-50/50 dark:bg-slate-800/30 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 space-y-4";
        div.innerHTML = `
            <div class="flex items-center gap-4 border-b dark:border-slate-800 pb-4 categoria-handle cursor-move">
                <i data-lucide="grip-vertical" class="w-5 h-5 text-slate-300"></i>
                <div class="flex-1">
                    <input type="text" oninput="atualizarLinksCategoria(this)" placeholder="${lang_category_links_placeholder}" class="categoria-titulo w-full px-4 py-2 rounded-xl bg-white dark:bg-zinc-900 border dark:border-slate-700 outline-none font-bold text-sm text-zinc-900 dark:text-white">
                </div>
                <button type="button" onclick="this.closest('.categoria-item').remove()" class="p-2 text-rose-500 hover:bg-rose-50 rounded-lg transition-all"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
            </div>
            <div class="links-container space-y-3 min-h-[10px]"></div>
            <button type="button" onclick="adicionarLink(this)" class="w-full py-2 border-2 border-dashed border-slate-200 dark:border-slate-800 rounded-xl text-slate-400 transition-all font-semibold text-xs uppercase hover:border-primary-500 hover:text-primary-500">+ ${lang_add_link}</button>
        `;
        container.appendChild(div);
        if (typeof lucide !== 'undefined') lucide.createIcons();
        initSortable();
    }

    function adicionarLink(btn) {
        const container = btn.closest('.categoria-item').querySelector('.links-container');
        const cat = btn.closest('.categoria-item').querySelector('.categoria-titulo').value;
        const div = document.createElement('div');
        div.className = "link-row flex flex-wrap md:flex-nowrap gap-3 p-3 bg-white dark:bg-zinc-900 rounded-xl border dark:border-slate-800 items-end shadow-sm";
        div.innerHTML = `
            <input type="hidden" name="link_categorias[]" value="${cat}">
            <div class="w-40">
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">${lang_icon_label}</label>
                <select name="link_icons[]" class="w-full px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800 border dark:border-slate-700 text-xs text-zinc-900 dark:text-white outline-none">${getIconOptions()}</select>
            </div>
            <div class="flex-1 min-w-[150px]">
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">${lang_btn_title_label}</label>
                <input type="text" name="link_titulos[]" required placeholder="${lang_title}" class="w-full px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800 border dark:border-slate-700 text-xs outline-none text-zinc-900 dark:text-white font-bold">
            </div>
            <div class="flex-1 min-w-[200px]">
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">${lang_url_label}</label>
                <input type="url" name="link_urls[]" required placeholder="https://" class="w-full px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800 border dark:border-slate-700 text-xs outline-none text-zinc-900 dark:text-white">
            </div>
            <div class="w-32">
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">${lang_target_label}</label>
                <select name="link_targets[]" class="w-full px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800 border dark:border-slate-700 text-xs text-zinc-900 dark:text-white outline-none">
                    <option value="_self">${lang_target_self}</option>
                    <option value="_blank">${lang_target_blank}</option>
                </select>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="p-2 text-rose-500 mb-1 hover:bg-rose-50 rounded-lg transition-all"><i data-lucide="x" class="w-4 h-4"></i></button>
        `;
        container.appendChild(div);
        if (typeof lucide !== 'undefined') lucide.createIcons();
        initSortable();
    }

    function atualizarLinksCategoria(input) {
        input.closest('.categoria-item').querySelectorAll('input[name="link_categorias[]"]').forEach(h => h.value = input.value);
    }

    function adicionarCategoriaAccordion() {
        const container = document.getElementById('lista-categorias-accordion');
        const div = document.createElement('div');
        div.className = "categoria-item bg-slate-50/50 dark:bg-slate-800/30 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 space-y-4";
        div.innerHTML = `
            <div class="flex items-center gap-4 border-b dark:border-slate-800 pb-4 categoria-handle cursor-move">
                <i data-lucide="grip-vertical" class="w-5 h-5 text-slate-300"></i>
                <div class="flex-1">
                    <label class="block text-xs font-bold uppercase text-slate-400 mb-1">${lang_category_title}</label>
                    <input type="text" oninput="atualizarAccordionsCategoria(this)" placeholder="${lang_category_accordion_placeholder}" class="categoria-titulo w-full px-4 py-2 rounded-xl bg-white dark:bg-zinc-900 border dark:border-slate-700 outline-none font-bold text-sm text-zinc-900 dark:text-white">
                </div>
                <button type="button" onclick="this.closest('.categoria-item').remove()" class="p-2 text-rose-500 hover:bg-rose-50 rounded-lg transition-all"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
            </div>
            <div class="accordions-container space-y-4 min-h-[10px]"></div>
            <button type="button" onclick="adicionarAccordionItem(this)" class="w-full py-2 border-2 border-dashed border-slate-200 dark:border-slate-800 rounded-xl text-slate-400 transition-all font-semibold text-xs uppercase hover:border-primary-500 hover:text-primary-500">+ ${lang_add_item_accordion}</button>
        `;
        container.appendChild(div);
        if (typeof lucide !== 'undefined') lucide.createIcons();
        initSortable();
    }

    function adicionarAccordionItem(btn) {
        const container = btn.closest('.categoria-item').querySelector('.accordions-container');
        const cat = btn.closest('.categoria-item').querySelector('.categoria-titulo').value;
        const div = document.createElement('div');
        div.className = "accordion-row p-4 bg-white dark:bg-zinc-900 rounded-xl border dark:border-slate-800 space-y-3 relative shadow-sm";
        div.innerHTML = `
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="cursor-move text-slate-300"><i data-lucide="grip-vertical" class="w-5 h-5"></i></div>
                    <button type="button" onclick="toggleAccordionEdit(this)" class="flex items-center gap-2 text-[10px] font-black uppercase text-primary-600 transition-all hover:text-primary-700">
                        <i data-lucide="chevron-down" class="w-3 h-3 transform transition-transform duration-200"></i> ${lang_item_minimize}
                    </button>
                </div>
                <button type="button" onclick="this.closest('.accordion-row').remove()" class="text-rose-500 hover:bg-rose-50 p-1 rounded-lg transition-all"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <input type="hidden" name="accordion_categorias[]" value="${cat}">
            <div class="accordion-edit-content">
                <div class="mb-4">
                    <div class="flex justify-between items-center mb-1">
                        <label class="block text-[10px] font-bold uppercase text-slate-400"><?php echo __('PAGE_ACCORDION_TITLE'); ?></label>
                    </div>
                    <input type="text" name="accordion_titulos[]" required placeholder="${lang_item_title_placeholder}" class="w-full px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800 border dark:border-slate-700 text-xs outline-none font-bold text-zinc-900 dark:text-white">
                </div>
                <div>
                    <div class="flex justify-between items-center mb-1">
                        <label class="block text-[10px] font-bold uppercase text-slate-400"><?php echo __('page_content'); ?></label>
                        <button type="button" onclick="openAiModal(this)" class="text-[9px] font-black uppercase text-primary-600 flex items-center gap-1 hover:text-primary-700">
                            <i data-lucide="sparkles" class="w-2.5 h-2.5"></i> <?php echo __('art_btn_magic'); ?>
                        </button>
                    </div>
                    <textarea name="accordion_conteudos[]" required class="accordion-editor"></textarea>
                </div>
            </div>
        `;
        container.appendChild(div);
        if (typeof lucide !== 'undefined') lucide.createIcons();
        initAccordionEditors();
        initSortable();
    }

    function initAccordionEditors() {
        $('.accordion-editor').each(function () {
            if (!$(this).next('.note-editor').length) {
                const editor = $(this);
                editor.summernote({
                    height: 200, tabsize: 2, lang: 'pt-BR',
                    toolbar: [['style', ['style']], ['font', ['bold', 'underline', 'clear']], ['color', ['color']], ['para', ['ul', 'ol', 'paragraph']], ['table', ['table']], ['insert', ['link', 'picture', 'video']], ['view', ['fullscreen', 'codeview']]],
                    callbacks: { onImageUpload: function (files) { for (let i = 0; i < files.length; i++) { sendFile(files[i], editor); } } }
                });
            }
        });
    }

    function atualizarAccordionsCategoria(input) {
        input.closest('.categoria-item').querySelectorAll('input[name="accordion_categorias[]"]').forEach(h => h.value = input.value);
    }

    $(document).ready(function () {
        $('.icon-select').each(function () { const sel = $(this).attr('data-selected'); $(this).html(getIconOptions(sel)); });

        $('#summernote').summernote({
            height: 400, tabsize: 2, lang: 'pt-BR',
            toolbar: [['style', ['style']], ['font', ['bold', 'underline', 'clear']], ['color', ['color']], ['para', ['ul', 'ol', 'paragraph']], ['table', ['table']], ['insert', ['link', 'picture', 'video']], ['view', ['fullscreen', 'codeview', 'help']]],
            callbacks: { onImageUpload: function (files) { for (let i = 0; i < files.length; i++) { sendFile(files[i], '#summernote'); } } }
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

        $('#tipo').on('change', function () {
            const t = $(this).val();
            $('#container-conteudo, #container-links, #container-accordions').addClass('hidden');
            if (t === 'links') {
                $('#container-links').removeClass('hidden');
                if ($('#lista-categorias').children().length === 0) adicionarCategoria();
            } else if (t === 'accordion') {
                $('#container-accordions').removeClass('hidden');
                if ($('#lista-categorias-accordion').children().length === 0) adicionarCategoriaAccordion();
            } else {
                $('#container-conteudo').removeClass('hidden');
            }
        }).trigger('change');

        $('form').on('submit', function () {
            if ($('#summernote').next('.note-editor').length) { $('#summernote').val($('#summernote').summernote('code')); }
            $('.accordion-editor').each(function () { if ($(this).next('.note-editor').length) { $(this).val($(this).summernote('code')); } });
        });
        if (typeof lucide !== 'undefined') lucide.createIcons();
        initAccordionEditors();
        initSortable();
    });

    function sendFile(file, editor) {
        let data = new FormData();
        data.append("image", file);
        data.append("csrf_token", "<?php echo gerarCsrfToken(); ?>");
        $.ajax({
            data: data, type: "POST", url: "<?php echo BASE_URL; ?>api/upload-image",
            cache: false, contentType: false, processData: false,
            success: function (url) {
                if (url.includes('uploads/')) { $(editor).summernote('insertImage', url); } else { alert('Erro: ' + url); }
            }
        });
    }
</script>
<?php require __DIR__ . '/_edit_ai_script.php'; ?>

