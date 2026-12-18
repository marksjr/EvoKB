<!-- Hero Section -->
<header class="relative bg-slate-100 dark:bg-[#09090b] py-24 sm:py-32 overflow-hidden border-b border-slate-200/80 dark:border-zinc-800/80 transition-colors">
    <!-- Decorative Blobs -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-[10%] -left-[10%] w-[40%] h-[40%] bg-primary-500/15 dark:bg-primary-500/20 rounded-full blur-[120px] animate-pulse"></div>
        <div class="absolute -bottom-[10%] -right-[10%] w-[40%] h-[40%] bg-primary-600/10 rounded-full blur-[120px]"></div>
    </div>

    <div class="relative max-w-5xl mx-auto px-4 text-center">
        <h1 class="text-4xl md:text-7xl font-black text-zinc-900 dark:text-white mb-6 tracking-tight leading-[1.1]">
            <?php
            $displayUserName = __('visitor');
            if (isset($_SESSION['usuario_id'])) {
                $displayUserName = $_SESSION['usuario_nome_completo'] ?? $_SESSION['usuario_nome'];
            }
            echo __('welcome_msg'); ?>, <span class="text-primary-600 dark:text-primary-400"><?php echo htmlspecialchars($displayUserName); ?></span>
        </h1>
        <p class="text-lg md:text-xl text-slate-600 dark:text-slate-300 mb-12 font-medium max-w-2xl mx-auto"><?php echo htmlspecialchars($siteTagline); ?></p>

        <!-- Search Form -->
        <form action="<?php echo BASE_URL; ?>" method="GET" class="relative max-w-3xl mx-auto group">
            <div class="flex items-center bg-white dark:bg-slate-800 rounded-3xl shadow-[0_20px_50px_rgba(0,0,0,0.3)] ring-1 ring-primary-500/30 dark:ring-primary-500/30 p-2.5 transition-all group-focus-within:ring-primary-500 group-focus-within:ring-2">

                <!-- Category Dropdown -->
                <div class="hidden sm:flex items-center px-5 border-r border-slate-100 dark:border-slate-700">
                    <select name="cat" class="bg-transparent text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 outline-none focus:ring-0 cursor-pointer transition-colors">
                        <option value="0"><?php echo __('search_all_categories'); ?></option>
                        <?php
                        foreach (($allCategories ?? []) as $ac): ?>
                            <option value="<?php echo (int) $ac['id']; ?>" <?php echo $cat_id == $ac['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($ac['nome']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <input type="text" id="live-search-input" name="q"
                    class="flex-1 block w-full bg-transparent border-0 py-4 pl-6 text-zinc-900 dark:text-white placeholder:text-slate-400 focus:ring-0 sm:text-base font-medium"
                    placeholder="<?php echo __('search_placeholder'); ?>"
                    value="<?php echo htmlspecialchars($busca); ?>" autocomplete="off">

                <button type="submit"
                    class="ml-2 inline-flex items-center gap-x-2 rounded-2xl bg-primary-600 px-8 py-4 text-sm font-black uppercase tracking-widest text-white shadow-lg hover:-translate-y-0.5 active:translate-y-0 transition-all shadow-primary-600/20">
                    <i data-lucide="search" class="w-5 h-5"></i>
                    <span class="hidden sm:inline"><?php echo __('btn_search'); ?></span>
                </button>
            </div>

            <!-- Live Results -->
            <div id="live-search-results"
                class="absolute left-0 right-0 mt-4 bg-white dark:bg-slate-800 rounded-3xl shadow-[0_30px_60px_rgba(0,0,0,0.4)] border border-slate-100 dark:border-slate-700 hidden z-50 text-left overflow-hidden animate-in fade-in slide-in-from-top-2 duration-200">
            </div>
        </form>
    </div>
</header>

<div class="max-w-[95%] mx-auto px-4 sm:px-6 lg:px-8 py-20">
    <?php if (!empty($busca) || $cat_id > 0 || !empty($tag_filter)): ?>

        <div class="mb-12 flex items-center justify-between">
            <h2 class="text-2xl font-black text-zinc-900 dark:text-white flex items-center gap-3 uppercase tracking-tighter italic">
                <span class="w-8 h-1 bg-primary-600 rounded-full"></span>
                <?php echo __('search_results_found'); ?>
            </h2>
        </div>

        <?php if (getConfig('enable_ai_search', '0') == '1' && !empty($busca)): ?>
            <div id="ai-search-container" class="mb-12 bg-primary-50 dark:bg-primary-900/10 rounded-[2rem] p-8 border border-primary-100 dark:border-primary-800/30 hidden">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-xl bg-primary-100 dark:bg-primary-800/50 flex items-center justify-center text-primary-600">
                        <i data-lucide="sparkles" class="w-5 h-5"></i>
                    </div>
                    <h3 class="text-lg font-black text-primary-900 dark:text-primary-100 uppercase tracking-tight"><?php echo __('ai_answer_title'); ?></h3>
                </div>
                <div id="ai-search-content" class="prose dark:prose-invert max-w-none text-primary-800 dark:text-primary-200 text-sm">
                    <div class="flex items-center gap-2 animate-pulse">
                        <div class="w-2 h-2 rounded-full bg-primary-400"></div>
                        <div class="w-2 h-2 rounded-full bg-primary-400" style="animation-delay: 200ms"></div>
                        <div class="w-2 h-2 rounded-full bg-primary-400" style="animation-delay: 400ms"></div>
                        <span class="ml-2 font-medium">Gerando resposta inteligente...</span>
                    </div>
                </div>
                <div id="ai-search-sources" class="mt-6 pt-4 border-t border-primary-200/50 dark:border-primary-800/50 hidden">
                    <p class="text-[10px] font-black uppercase tracking-widest text-primary-500 mb-3"><?php echo __('ai_sources'); ?></p>
                    <div id="ai-sources-list" class="grid grid-cols-1 md:grid-cols-2 gap-3"></div>
                </div>
                <div id="ai-search-feedback" class="mt-4 pt-3 border-t border-primary-200/40 dark:border-primary-800/40 hidden flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                    <span>Esta resposta foi útil?</span>
                    <div class="flex items-center gap-2">
                        <button type="button" data-ai-fb="useful" class="px-3 py-1 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 hover:border-emerald-500 text-emerald-600 font-bold transition-colors">Sim</button>
                        <button type="button" data-ai-fb="not_useful" class="px-3 py-1 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 hover:border-rose-500 text-rose-600 font-bold transition-colors">Não</button>
                    </div>
                </div>
            </div>
            
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const query = <?php echo json_encode($busca); ?>;
                if(query.length >= 3) {
                    const aiContainer = document.getElementById('ai-search-container');
                    const aiContent = document.getElementById('ai-search-content');
                    const aiFeedbackBox = document.getElementById('ai-search-feedback');
                    aiContainer.classList.remove('hidden');
                    
                    fetch('<?php echo BASE_URL; ?>api/ai-search?q=' + encodeURIComponent(query))
                        .then(res => res.json())
                        .then(data => {
                            if(data.success && data.answer) {
                                aiContent.innerHTML = data.answer;
                                if(Array.isArray(data.sources) && data.sources.length > 0) {
                                    document.getElementById('ai-search-sources').classList.remove('hidden');
                                    const sourcesList = document.getElementById('ai-sources-list');
                                    sourcesList.textContent = '';
                                    data.sources.forEach((s, idx) => {
                                        const link = document.createElement('a');
                                        const safeUrl = (typeof s.url === 'string' && /^(https?:\/\/|\/)/i.test(s.url)) ? s.url : '#';
                                        link.href = safeUrl;
                                        link.className = 'block p-3 rounded-xl bg-white dark:bg-zinc-900 text-xs border border-primary-200 dark:border-primary-800 hover:border-primary-500 transition-colors shadow-sm';
                                        const titleRow = document.createElement('div');
                                        titleRow.className = 'font-bold text-primary-600 dark:text-primary-400 flex items-center gap-1.5';
                                        const icon = document.createElement('i');
                                        icon.setAttribute('data-lucide', 'file-text');
                                        icon.className = 'w-3.5 h-3.5 shrink-0';
                                        titleRow.appendChild(icon);
                                        const label = '[Fonte ' + (idx + 1) + '] ' + (s.titulo || '') + (s.heading ? ' — ' + s.heading : '');
                                        titleRow.appendChild(document.createTextNode(label));
                                        link.appendChild(titleRow);
                                        if (s.excerpt) {
                                            const ex = document.createElement('p');
                                            ex.className = 'mt-1 text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2';
                                            ex.textContent = s.excerpt;
                                            link.appendChild(ex);
                                        }
                                        sourcesList.appendChild(link);
                                    });
                                    if(typeof lucide !== 'undefined') lucide.createIcons();
                                }
                                if (data.metric_id && aiFeedbackBox) {
                                    aiFeedbackBox.classList.remove('hidden');
                                    aiFeedbackBox.querySelectorAll('button[data-ai-fb]').forEach(btn => {
                                        btn.addEventListener('click', function() {
                                            const fb = this.getAttribute('data-ai-fb');
                                            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                                            fetch('<?php echo BASE_URL; ?>api/ai-feedback', {
                                                method: 'POST',
                                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                                                body: JSON.stringify({ metric_id: data.metric_id, feedback: fb, csrf_token: csrf })
                                            }).then(r => r.json()).then(() => {
                                                aiFeedbackBox.textContent = 'Obrigado pelo feedback!';
                                            }).catch(() => {
                                                aiFeedbackBox.textContent = 'Não foi possível registrar o feedback.';
                                            });
                                        });
                                    });
                                }
                            } else {
                                aiContent.innerHTML = `<p class="text-slate-500 italic">A IA não encontrou informações suficientes nos artigos publicados para gerar uma resposta exata para esta pergunta.</p>`;
                            }
                        })
                        .catch(() => {
                            aiContent.innerHTML = `<p class="text-rose-500 italic">Ocorreu um erro ao tentar gerar a resposta com a IA. Utilize os resultados de busca abaixo.</p>`;
                        });
                }
            });
            </script>
        <?php endif; ?>

        <?php if (empty($resultados)): ?>
            <div class="text-center py-20 bg-white dark:bg-zinc-900 rounded-[3rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30">
                <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-slate-50 dark:bg-slate-800 mb-6 text-slate-300">
                    <i data-lucide="search-x" class="w-12 h-12"></i>
                </div>
                <h3 class="text-2xl font-black text-zinc-900 dark:text-white"><?php echo __('search_no_results'); ?></h3>
                <p class="mt-2 text-slate-500 max-w-sm mx-auto"><?php echo __('search_try_adjust'); ?></p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($resultados as $art):
                    $isPagina = ($art['tipo'] ?? 'artigo') === 'pagina';
                    $itemUrl = $art['url'] ?? (BASE_URL . ($isPagina ? 'page/' : 'article/') . ($art['slug'] ?? $art['id']) . (!$isPagina && $busca ? '?q=' . urlencode($busca) : ''));
                ?>
                    <a href="<?php echo htmlspecialchars($itemUrl, ENT_QUOTES, 'UTF-8'); ?>"
                        class="group">
                        <article class="bg-white dark:bg-zinc-900 p-8 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 hover:shadow-[0_20px_50px_rgba(0,0,0,0.1)] hover:-translate-y-2 transition-all duration-500 h-full flex flex-col border-b-4 border-transparent hover:border-primary-500">
                            <div class="mb-3">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-widest <?php echo $isPagina ? 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300' : 'bg-primary-50 text-primary-700 dark:bg-primary-900/30 dark:text-primary-300'; ?>">
                                    <?php echo $isPagina ? 'Página' : 'Artigo'; ?>
                                </span>
                            </div>
                            <h3 class="text-xl font-black text-zinc-900 dark:text-white group-transition-colors mb-3 leading-tight">
                                <?php echo htmlspecialchars($art['titulo']); ?></h3>
                            <p class="text-sm text-slate-500 dark:text-slate-400 line-clamp-3 mb-6 flex-grow leading-relaxed">
                                <?php echo htmlspecialchars(strip_tags((string) ($art['resumo'] ?? ''))); ?></p>
                            <div class="mt-auto flex items-center justify-between text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 pt-6 border-t border-slate-50 dark:border-slate-800">
                                <span class="flex items-center gap-2"><i data-lucide="calendar" class="w-3.5 h-3.5 text-primary-500"></i><?php echo formatarData($art['data_criacao']); ?></span>
                                <span class="flex items-center gap-2"><i data-lucide="eye" class="w-3.5 h-3.5 text-primary-500"></i><?php echo (int) $art['views']; ?></span>
                            </div>
                        </article>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if (isset($totalPages) && $totalPages > 1): ?>
                <div class="mt-12 flex flex-wrap items-center justify-center gap-2">
                    <?php
                    $baseParams = [];
                    if (!empty($busca)) $baseParams['q'] = $busca;
                    if (!empty($cat_id)) $baseParams['cat'] = $cat_id;
                    if (!empty($tag_filter)) $baseParams['tag'] = $tag_filter;
                    for ($p = 1; $p <= $totalPages; $p++):
                        $baseParams['page'] = $p;
                    ?>
                        <a href="<?php echo BASE_URL . '?' . http_build_query($baseParams); ?>"
                           class="px-4 py-2 rounded-xl text-sm font-bold <?php echo $p === ($page ?? 1) ? 'bg-primary-600 text-white' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700'; ?>">
                            <?php echo $p; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    <?php else: ?>

        <!-- Categories Grid -->
        <div class="mb-12 flex items-center justify-between">
            <h2 class="text-2xl font-black text-zinc-900 dark:text-white flex items-center gap-3 uppercase tracking-tighter italic">
                <span class="w-8 h-1 bg-primary-600 rounded-full"></span>
                <?php echo __('search_browse_categories'); ?>
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php foreach ($categoriasHome as $cat): ?>
                <div class="group bg-white dark:bg-zinc-900 rounded-[2.5rem] shadow-sm ring-1 ring-primary-500 dark:ring-primary-500 hover:shadow-[0_20px_50px_rgba(0,0,0,0.1)] hover:-translate-y-2 transition-all duration-500 flex flex-col overflow-hidden">
                    <div class="p-8 pb-0">
                        <div class="flex items-center justify-between mb-6">
                            <div class="w-12 h-12 rounded-2xl bg-slate-50 dark:bg-slate-800/50 flex items-center justify-center text-primary-600 transition-transform group-hover:scale-110 group-hover:rotate-3">
                                <i data-lucide="folder" class="w-6 h-6"></i>
                            </div>
                            <span class="text-[10px] font-black text-primary-600 bg-slate-50 dark:bg-slate-800/50 px-3 py-1.5 rounded-full uppercase tracking-widest"><?php echo count($cat['artigos']); ?> <?php echo __('menu_articles'); ?></span>
                        </div>
                        <h3 class="text-xl font-black text-zinc-900 dark:text-white mb-6">
                            <a href="<?php echo BASE_URL; ?>?cat=<?php echo (int) $cat['id']; ?>"
                                class="transition-colors uppercase tracking-tight"><?php echo htmlspecialchars($cat['nome']); ?></a>
                        </h3>
                        
                        <?php if (empty($cat['artigos'])): ?>
                            <p class="text-sm text-slate-400 italic mb-8"><?php echo __('search_no_recent'); ?></p>
                        <?php else: ?>
                            <ul class="space-y-4 mb-8">
                                <?php foreach ($cat['artigos'] as $artigo): ?>
                                    <li>
                                        <a href="<?php echo BASE_URL; ?>article/<?php echo htmlspecialchars($artigo['slug'] ?? $artigo['id']); ?>"
                                            class="flex items-start text-sm text-slate-600 dark:text-slate-400 transition-colors group/link">
                                            <i data-lucide="file-text" class="w-4 h-4 mr-3 text-slate-300 mt-0.5 shrink-0 group-hover/link:text-primary-400"></i>
                                            <span class="truncate font-medium"><?php echo htmlspecialchars($artigo['titulo']); ?></span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($cat['artigos'])): ?>
                        <div class="mt-auto px-8 py-5 bg-slate-50/50 dark:bg-slate-800/30 border-t border-slate-100 dark:border-slate-800/50">
                            <a href="<?php echo BASE_URL; ?>?cat=<?php echo (int) $cat['id']; ?>"
                                class="text-[10px] font-black text-primary-600 dark:text-primary-400 flex items-center justify-end uppercase tracking-[0.2em] group/btn">
                                <?php echo __('search_see_all'); ?> <i data-lucide="arrow-right" class="w-3.5 h-3.5 ml-2 transition-transform group-hover/btn:translate-x-1"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>
</div>

<script>
    // Live Search Logic
    const searchInput = document.getElementById('live-search-input');
    const searchResults = document.getElementById('live-search-results');
    let searchTimeout = null;

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const query = this.value;
            clearTimeout(searchTimeout);
            if (query.length < 2) {
                searchResults.classList.add('hidden');
                return;
            }
                            searchResults.innerHTML = '<div class="p-4 text-sm text-slate-500"><?php echo __('search_searching'); ?></div>';
                            searchResults.classList.remove('hidden');
                            searchTimeout = setTimeout(() => {
                                fetch('<?php echo BASE_URL; ?>api/search?q=' + encodeURIComponent(query))
                                    .then(response => response.json())
                                    .then(data => {
                        searchResults.innerHTML = '';
                        if (Array.isArray(data) && data.length > 0) {
                            data.forEach(item => {
                                const a = document.createElement('a');
                                const targetUrl = (typeof item.url === 'string' && /^(https?:\/\/|\/)/i.test(item.url))
                                    ? item.url
                                    : ('<?php echo BASE_URL; ?>article/' + (item.slug || ''));
                                a.href = targetUrl;
                                a.className = 'block px-4 py-3 border-b border-slate-100 dark:border-slate-700 last:border-0 hover:bg-slate-50 dark:hover:bg-slate-700/50';
                                const headerRow = document.createElement('div');
                                headerRow.className = 'flex items-center justify-between gap-2';
                                const tDiv = document.createElement('div');
                                tDiv.className = 'font-semibold text-zinc-900 dark:text-white text-sm truncate';
                                tDiv.textContent = item.titulo || '';
                                const badge = document.createElement('span');
                                badge.className = 'text-[10px] font-bold uppercase px-2 py-0.5 rounded-full shrink-0 ' + (item.tipo === 'pagina' ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300');
                                badge.textContent = item.tipo === 'pagina' ? 'Página' : 'Artigo';
                                headerRow.appendChild(tDiv);
                                headerRow.appendChild(badge);
                                const rDiv = document.createElement('div');
                                rDiv.className = 'text-xs text-slate-500 truncate mt-0.5';
                                rDiv.textContent = item.resumo || '';
                                a.appendChild(headerRow);
                                a.appendChild(rDiv);
                                searchResults.appendChild(a);
                            });
                        } else {
                            searchResults.innerHTML = '<div class="p-4 text-sm text-slate-500"><?php echo __('search_no_results'); ?></div>';
                        }
                    })
                    .catch(() => {
                        searchResults.innerHTML = '<div class="p-4 text-sm text-rose-500">Erro ao buscar. Tente novamente.</div>';
                    });
            }, 300);
        });
    }
</script>

