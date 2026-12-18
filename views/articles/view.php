<!-- Reading Progress Bar -->
<div class="fixed top-16 left-0 w-full h-1 z-[60] pointer-events-none">
    <div id="readingProgress" class="h-full bg-primary-600 transition-all duration-150" style="width: 0%"></div>
</div>

<div class="max-w-[95%] mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <!-- Breadcrumb -->
    <nav class="flex mb-6 text-sm text-slate-500 dark:text-slate-400" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1 md:space-x-3">
            <li class="inline-flex items-center">
                <a href="<?php echo BASE_URL; ?>" class="inline-flex items-center dark:hover:text-white">
                    <i data-lucide="home" class="w-4 h-4 mr-2"></i>
                    <?php echo __('home'); ?>
                </a>
            </li>
            <?php if (!empty($artigo['categoria_nome'])): ?>
                <li>
                    <div class="flex items-center">
                        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
                        <a href="<?php echo BASE_URL; ?>?cat=<?php echo (int) $artigo['categoria_id']; ?>"
                            class="ml-1 text-sm font-medium dark:hover:text-white"><?php echo htmlspecialchars($artigo['categoria_nome']); ?></a>
                    </div>
                </li>
            <?php endif; ?>
            <li aria-current="page">
                <div class="flex items-center">
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
                    <span
                        class="ml-1 text-sm font-medium text-zinc-900 dark:text-white truncate max-w-xs"><?php echo htmlspecialchars($artigo['titulo']); ?></span>
                </div>
            </li>
        </ol>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">

        <!-- Main Content -->
        <div class="lg:col-span-3">
            <article
                class="bg-white dark:bg-zinc-900 p-8 rounded-2xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30">

                <header class="mb-8 border-b border-slate-100 dark:border-slate-800 pb-8">
                    <h1 class="text-3xl md:text-4xl font-extrabold text-zinc-900 dark:text-white mb-4 leading-tight">
                        <?php echo htmlspecialchars($artigo['titulo']); ?>
                    </h1>

                    <div class="flex flex-wrap items-center gap-4 text-sm text-slate-500 dark:text-slate-400">
                        <span class="flex items-center"><i data-lucide="calendar"
                                class="w-4 h-4 mr-1.5"></i><?php echo formatarData($artigo['data_criacao']); ?></span>
                        <span class="flex items-center"><i data-lucide="eye"
                                class="w-4 h-4 mr-1.5"></i><?php echo (int) $artigo['views']; ?>
                            <?php echo __('view_views'); ?></span>
                        <span class="flex items-center"><i data-lucide="clock"
                                class="w-4 h-4 mr-1.5"></i><?php echo ceil(str_word_count(strip_tags($artigo['conteudo'] ?? '')) / 200); ?>
                            <?php echo __('view_reading_time'); ?></span>

                        <!-- Admin Actions -->
                        <?php if (isset($_SESSION['usuario_nivel']) && ($_SESSION['usuario_nivel'] == 'admin' || $_SESSION['usuario_nivel'] == 'editor')): ?>
                            <div class="ml-auto flex gap-2">
                                <a href="<?php echo BASE_URL; ?>admin/articles/edit?id=<?php echo $artigo['id']; ?>"
                                    class="text-primary-600 font-medium"><?php echo __('view_edit'); ?></a>
                                <span class="text-slate-300">|</span>
                                <form method="POST" action="<?php echo BASE_URL; ?>admin/articles/delete" class="inline"
                                    onsubmit="return confirm('<?php echo __('confirm_delete'); ?>');">
                                    <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                    <input type="hidden" name="id" value="<?php echo (int) $artigo['id']; ?>">
                                    <button type="submit"
                                        class="text-red-600 hover:text-red-700 font-medium"><?php echo __('view_delete'); ?></button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </header>

                <!-- AI Summary -->
                <?php if (!empty($artigo['resumo'])): ?>
                    <div
                        class="mb-8 bg-slate-50 dark:bg-slate-800/50 rounded-xl p-6 border-l-4 border-primary-500 relative overflow-hidden">
                        <div class="absolute top-0 right-0 p-4 opacity-10"><i data-lucide="sparkles"
                                class="w-16 h-16 text-primary-500"></i></div>
                        <h3 class="text-xs font-bold text-primary-600 dark:text-primary-400 uppercase tracking-wider mb-2">
                            <?php echo __('ai_summary'); ?>
                        </h3>
                        <p class="text-slate-700 dark:text-slate-300 italic leading-relaxed text-sm">
                            <?php echo htmlspecialchars($artigo['resumo']); ?>
                        </p>
                    </div>
                <?php endif; ?>

                <!-- Attachments (Placeholder logic for now) -->
                <?php if (isset($anexos) && !empty($anexos)): ?>
                    <div class="mb-8 grid gap-2 sm:grid-cols-2">
                        <?php foreach ($anexos as $anexo): ?>
                            <?php if (!isSafeHref($anexo['caminho_arquivo'] ?? '')) continue; ?>
                            <a href="<?php echo htmlspecialchars($anexo['caminho_arquivo'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer"
                                class="flex items-center p-3 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors group">
                                <div
                                    class="bg-primary-100 dark:bg-primary-900/30 p-2 rounded text-primary-600 dark:text-primary-400 mr-3">
                                    <i data-lucide="paperclip" class="w-5 h-5"></i>
                                </div>
                                <div class="truncate">
                                    <div
                                        class="text-sm font-medium text-zinc-900 dark:text-white truncate group-transition-colors">
                                        <?php echo htmlspecialchars($anexo['nome_original']); ?>
                                    </div>
                                    <div class="text-xs text-slate-500"><?php echo round($anexo['tamanho'] / 1024, 1); ?> KB
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Content -->
                <div
                    class="prose prose-slate dark:prose-invert max-w-none prose-headings:font-bold prose-a:text-primary-600 prose-img:rounded-xl prose-img:shadow-lg">
                    <?php echo sanitizeHtml($artigo['conteudo']); ?>
                </div>

                <!-- Tags -->
                <?php if (!empty($tags)): ?>
                    <div class="print:hidden mt-10 pt-6 border-t border-slate-100 dark:border-slate-800">
                        <div class="flex flex-wrap gap-2">
                            <?php foreach ($tags as $tag): ?>
                                <a href="<?php echo BASE_URL; ?>?tag=<?php echo urlencode($tag); ?>"
                                    class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-300 dark:/30 dark:transition-colors">
                                    #<?php echo htmlspecialchars($tag); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

            </article>

            <!-- Feedback -->
            <div
                class="print:hidden mt-8 bg-white dark:bg-zinc-900 p-6 rounded-2xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 text-center">
                <h4 class="text-base font-semibold text-zinc-900 dark:text-white mb-4">
                    <?php echo __('view_feedback_title'); ?>
                </h4>
                <div class="flex justify-center gap-4">
                    <button id="btn-like" onclick="sendFeedback('like')"
                        class="flex items-center px-4 py-2 rounded-full border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-green-50 hover:text-green-600 hover:border-green-200 dark:hover:bg-green-900/20 dark:hover:text-green-400 transition-all">
                        <i data-lucide="thumbs-up" class="w-5 h-5 mr-2"></i>
                        <?php echo __('view_feedback_yes'); ?> (<span
                            id="likes-count"><?php echo (int) $feedback_counts['likes']; ?></span>)
                    </button>
                    <button id="btn-dislike" onclick="sendFeedback('dislike')"
                        class="flex items-center px-4 py-2 rounded-full border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-red-50 hover:text-red-600 hover:border-red-200 dark:hover:bg-red-900/20 dark:hover:text-green-400 transition-all">
                        <i data-lucide="thumbs-down" class="w-5 h-5 mr-2"></i>
                        <?php echo __('view_feedback_no'); ?> (<span
                            id="dislikes-count"><?php echo (int) $feedback_counts['dislikes']; ?></span>)
                    </button>
                </div>
                <p id="feedback-msg" class="mt-3 text-sm text-slate-500"></p>
            </div>

            <!-- Comments Section -->
            <?php if (getConfig('enable_comments', '0') == '1'): ?>
                <div class="print:hidden mt-12 space-y-8">
                    <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-4">
                        <h3 class="text-xl font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                            <i data-lucide="message-square" class="w-6 h-6 text-primary-500"></i>
                            <?php echo __('menu_comments'); ?> (<?php echo count($comentarios); ?>)
                        </h3>
                    </div>

                    <!-- Comment Form -->
                    <?php if (isset($_SESSION['usuario_id'])): ?>
                        <div
                            class="bg-white dark:bg-zinc-900 p-6 rounded-2xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30">
                            <form id="comment-form" class="space-y-4">
                                <input type="hidden" name="artigo_id" value="<?php echo (int) $artigo['id']; ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                <textarea name="comentario" required rows="3"
                                    placeholder="<?php echo __('view_comment_placeholder'); ?>"
                                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white focus:ring-2 focus:ring-primary-500 outline-none transition-all"></textarea>
                                <div class="flex justify-end">
                                    <button type="submit"
                                        class="bg-primary-600 text-white px-6 py-2 rounded-xl font-bold transition-all shadow-lg shadow-primary-500/20">
                                        <?php echo __('view_send_comment'); ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php else: ?>
                        <div
                            class="bg-slate-50 dark:bg-slate-800/50 p-6 rounded-2xl text-center border-2 border-dashed border-slate-200 dark:border-slate-700">
                            <p class="text-slate-600 dark:text-slate-400 mb-4"><?php echo __('view_login_to_comment'); ?>
                            </p>
                            <a href="<?php echo BASE_URL; ?>login"
                                class="inline-flex items-center px-6 py-2 bg-primary-600 text-white rounded-xl font-bold transition-all"><?php echo __('menu_login'); ?></a>
                        </div>
                    <?php endif; ?>

                    <!-- Comments List -->
                    <div id="comments-list" class="space-y-6">
                        <?php foreach ($comentarios as $c): ?>
                            <div id="comment-<?php echo (int) $c['id']; ?>"
                                class="flex gap-4 p-4 rounded-2xl bg-white dark:bg-zinc-900 shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30">
                                <div
                                    class="h-10 w-10 rounded-full bg-gradient-to-br from-primary-500 to-primary-600 flex items-center justify-center text-white font-bold shrink-0">
                                    <?php echo strtoupper(substr($c['usuario_nome'], 0, 1)); ?>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-1">
                                        <div class="flex items-center gap-2">
                                            <h4 class="text-sm font-black text-zinc-900 dark:text-white">
                                                <?php echo htmlspecialchars($c['nome_completo'] ?: $c['usuario_nome']); ?>
                                            </h4>
                                            <?php if ($c['usuario_nivel'] === 'admin'): ?>
                                                <span
                                                    class="bg-red-100 text-red-600 text-[8px] font-black px-1.5 py-0.5 rounded uppercase">Admin</span>
                                            <?php elseif ($c['usuario_nivel'] === 'editor'): ?>
                                                <span
                                                    class="bg-primary-100 text-primary-600 text-[8px] font-black px-1.5 py-0.5 rounded uppercase">Editor</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span
                                                class="text-[10px] text-slate-400 font-bold uppercase tracking-tighter"><?php echo formatarData($c['data_comentario'], true); ?></span>

                                            <?php
                                            $podeExcluir = false;
                                            if (isset($_SESSION['usuario_id'])) {
                                                if ($_SESSION['usuario_nivel'] === 'admin') {
                                                    $podeExcluir = true;
                                                } elseif ($_SESSION['usuario_id'] == $c['usuario_id']) {
                                                    $podeExcluir = true;
                                                }
                                            }
                                            if ($podeExcluir): ?>
                                                <button onclick="deleteComment(<?php echo $c['id']; ?>)"
                                                    class="text-slate-400 hover:text-red-500 transition-colors"
                                                    title="Excluir Comentário">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                                        <?php echo nl2br(htmlspecialchars($c['comentario'])); ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>

        <!-- Sidebar -->
        <aside class="lg:col-span-1 space-y-6">

            <!-- TOC Card -->
            <div id="toc-card" class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 p-5 print:hidden sticky top-24 hidden">
                <h3 class="text-sm font-bold text-zinc-900 dark:text-white uppercase tracking-wider mb-4 pb-2 border-b border-slate-100 dark:border-slate-800">
                    <?php echo __('view_toc'); ?>
                </h3>
                <nav id="toc-nav">
                    <ul id="toc-list" class="space-y-1 text-sm"></ul>
                </nav>
            </div>

            <!-- Actions Card -->
            <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 p-4">
                <button onclick="window.print()"
                    class="w-full flex items-center justify-center px-4 py-2 mb-2 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors text-sm font-medium">
                    <i data-lucide="printer" class="w-4 h-4 mr-2"></i>
                    <?php echo __('view_print'); ?>
                </button>
                <a href="<?php echo BASE_URL; ?>export-pdf?id=<?php echo $artigo['id']; ?>" target="_blank"
                    class="w-full flex items-center justify-center px-4 py-2 mb-2 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors text-sm font-medium">
                    <i data-lucide="download" class="w-4 h-4 mr-2"></i>
                    <?php echo __('view_export_pdf'); ?>
                </a>
                <button onclick="copyLink()"
                    class="w-full flex items-center justify-center px-4 py-2 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors text-sm font-medium">
                    <i data-lucide="link" class="w-4 h-4 mr-2"></i>
                    <?php echo __('view_copy_link'); ?>
                </button>
            </div>

            <!-- Related Articles -->
            <?php if (!empty($relacionados)): ?>
                <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 p-5">
                    <h3
                        class="text-sm font-bold text-zinc-900 dark:text-white uppercase tracking-wider mb-4 pb-2 border-b border-slate-100 dark:border-slate-800">
                        <?php echo __('view_related'); ?>
                    </h3>
                    <ul class="space-y-4">
                        <?php foreach ($relacionados as $rel): ?>
                            <li>
                                <a href="<?php echo BASE_URL; ?>article/<?php echo htmlspecialchars($rel['slug'] ?? $rel['id']); ?>"
                                    class="block group">
                                    <h4
                                        class="text-sm font-bold text-slate-700 dark:text-slate-300 group-transition-colors line-clamp-2">
                                        <?php echo htmlspecialchars($rel['titulo']); ?>
                                    </h4>
                                    <span
                                        class="text-[10px] text-slate-400 font-bold uppercase tracking-tighter"><?php echo formatarData($rel['data_criacao']); ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

        </aside>
    </div>
</div>

<script>
    function copyLink() {
        navigator.clipboard.writeText(window.location.href).then(() => {
            alert("<?php echo __('view_copy_success'); ?>");
        });
    }

    function sendFeedback(type) {
        const id = <?php echo $artigo['id']; ?>;
        const msg = document.getElementById('feedback-msg');
        const btnLike = document.getElementById('btn-like');
        const btnDislike = document.getElementById('btn-dislike');
        const formData = new FormData();
        formData.append('artigo_id', id);
        formData.append('tipo', type);
        formData.append('csrf_token', '<?php echo gerarCsrfToken(); ?>');

        // Disable buttons during request
        btnLike.disabled = true;
        btnDislike.disabled = true;

        fetch('<?php echo BASE_URL; ?>api/feedback', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('likes-count').textContent = data.likes;
                    document.getElementById('dislikes-count').textContent = data.dislikes;
                    msg.textContent = "<?php echo __('view_feedback_thanks'); ?>";
                    msg.className = "mt-3 text-sm text-green-600";

                    // Highlight active button
                    const activeClass = 'ring-2 ring-offset-2 dark:ring-offset-zinc-900';
                    btnLike.classList.remove(...activeClass.split(' '), 'ring-green-500', 'bg-green-50', 'text-green-600', 'border-green-200', 'dark:bg-green-900/20', 'dark:text-green-400');
                    btnDislike.classList.remove(...activeClass.split(' '), 'ring-red-500', 'bg-red-50', 'text-red-600', 'border-red-200', 'dark:bg-red-900/20', 'dark:text-red-400');
                    if (type === 'like') {
                        btnLike.classList.add(...activeClass.split(' '), 'ring-green-500', 'bg-green-50', 'text-green-600', 'border-green-200', 'dark:bg-green-900/20', 'dark:text-green-400');
                    } else {
                        btnDislike.classList.add(...activeClass.split(' '), 'ring-red-500', 'bg-red-50', 'text-red-600', 'border-red-200', 'dark:bg-red-900/20', 'dark:text-red-400');
                    }
                } else {
                    msg.textContent = data.message || 'Erro ao processar.';
                    msg.className = "mt-3 text-sm text-red-600";
                }
            })
            .catch(() => {
                msg.textContent = 'Erro de conexão. Tente novamente.';
                msg.className = "mt-3 text-sm text-red-600";
            })
            .finally(() => {
                btnLike.disabled = false;
                btnDislike.disabled = false;
            });
    }

    // Reading Progress & Copy Code
    document.addEventListener('DOMContentLoaded', function () {
        // ... (Reading Progress & Copy Code logic from view.php)
        window.addEventListener('scroll', () => {
            const totalHeight = document.documentElement.scrollHeight - window.innerHeight;
            const progress = (window.pageYOffset / totalHeight) * 100;
            document.getElementById('readingProgress').style.width = progress + '%';
        });

        // Table of Contents generation
        const contentEl = document.querySelector('.prose');
        const tocCard = document.getElementById('toc-card');
        const tocList = document.getElementById('toc-list');
        if (contentEl && tocCard && tocList) {
            const headings = contentEl.querySelectorAll('h2, h3');
            if (headings.length > 1) {
                headings.forEach(function (heading, index) {
                    const id = 'heading-' + index;
                    heading.id = id;
                    const li = document.createElement('li');
                    const a = document.createElement('a');
                    a.href = '#' + id;
                    a.textContent = heading.textContent;
                    a.className = 'block py-1 text-slate-600 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 transition-colors';
                    a.setAttribute('data-toc-link', id);
                    if (heading.tagName === 'H3') {
                        li.className = 'pl-4';
                    }
                    li.appendChild(a);
                    tocList.appendChild(li);
                });
                tocCard.classList.remove('hidden');

                // Highlight current section on scroll
                const tocLinks = tocList.querySelectorAll('a[data-toc-link]');
                const observer = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            tocLinks.forEach(function (link) {
                                link.classList.remove('text-primary-600', 'dark:text-primary-400', 'font-semibold');
                                link.classList.add('text-slate-600', 'dark:text-slate-400');
                            });
                            const activeLink = tocList.querySelector('a[data-toc-link="' + entry.target.id + '"]');
                            if (activeLink) {
                                activeLink.classList.remove('text-slate-600', 'dark:text-slate-400');
                                activeLink.classList.add('text-primary-600', 'dark:text-primary-400', 'font-semibold');
                            }
                        }
                    });
                }, { rootMargin: '0px 0px -70% 0px', threshold: 0 });

                headings.forEach(function (heading) { observer.observe(heading); });
            }
        }
    });

    const commentForm = document.getElementById('comment-form');
    if (commentForm) {
        commentForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            const originalText = btn.textContent;
            btn.disabled = true;
            btn.textContent = "<?php echo __('view_comment_sending'); ?>";

            const formData = new FormData(this);
            fetch('<?php echo BASE_URL; ?>api/comments/save', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.success) location.reload();
                    else { alert(data.message); btn.disabled = false; btn.textContent = originalText; }
                });
        });
    }

    function deleteComment(id) {
        if (!confirm("<?php echo __('view_comment_delete_confirm'); ?>")) return;
        const formData = new FormData();
        formData.append('comment_id', id);
        formData.append('csrf_token', '<?php echo gerarCsrfToken(); ?>');
        fetch('<?php echo BASE_URL; ?>api/comments/delete', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => { if (data.success) location.reload(); else alert(data.message); });
    }
</script>
