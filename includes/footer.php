<?php
// --- Busca de Menus do Rodapé ---
$stmtFooter = $pdo->query("SELECT id, titulo, url, target FROM menus WHERE posicao = 'footer' AND parent_id IS NULL ORDER BY ordem ASC");
$footerRoots = $stmtFooter->fetchAll(PDO::FETCH_ASSOC);

// Buscar submenus do footer
$stmtFooterSubs = $pdo->query("SELECT id, titulo, url, target, parent_id FROM menus WHERE posicao = 'footer' AND parent_id IS NOT NULL ORDER BY ordem ASC");
$footerSubRaw = $stmtFooterSubs->fetchAll(PDO::FETCH_ASSOC);
$footerSubmenus = [];
foreach ($footerSubRaw as $sub) {
    $footerSubmenus[$sub['parent_id']][] = $sub;
}

$siteNameFooter = getConfig('site_name', 'Evo KB');
$siteLogoFooter = getConfig('site_logo_url', '');
$logoTypeFooter = getConfig('logo_type', 'text');
$logoTextFooter = getConfig('logo_text', '');
$logoUploadFooter = getConfig('logo_upload_path', '');

// --- Dados de Suporte ---
$footerDescription = getConfig('footer_description', '');

// --- Links Sociais Dinâmicos ---
$stmtSoc = $pdo->query("SELECT nome, url, icone FROM links_sociais ORDER BY ordem ASC");
$sociaisFooter = $stmtSoc->fetchAll(PDO::FETCH_ASSOC);
?>
<!-- Font Awesome 6 Brands -->
<link rel="stylesheet" href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/fontawesome/css/all.min.css">

<footer
    class="mt-20 border-t border-slate-100 dark:border-slate-800 bg-white dark:bg-zinc-900 transition-colors duration-300">
    <div class="max-w-[95%] mx-auto px-4 sm:px-6 lg:px-8 py-16">

        <!-- Topo: Logo e Descrição -->
        <div class="mb-12 space-y-4">
            <div class="flex items-center gap-3 group">
                <?php
                if ($logoTypeFooter === 'upload' && !empty($logoUploadFooter)): ?>
                    <img class="h-8 w-auto transition-transform group-hover:scale-105"
                        src="<?php echo htmlspecialchars($logoUploadFooter); ?>"
                        alt="<?php echo htmlspecialchars($siteNameFooter); ?>">
                <?php elseif ($logoTypeFooter === 'url' && !empty($siteLogoFooter)): ?>
                    <img class="h-8 w-auto transition-transform group-hover:scale-105"
                        src="<?php echo htmlspecialchars($siteLogoFooter); ?>"
                        alt="<?php echo htmlspecialchars($siteNameFooter); ?>">
                <?php elseif ($logoTypeFooter === 'custom_text' && !empty($logoTextFooter)): ?>
                    <h3 class="font-black text-2xl tracking-tighter text-zinc-900 dark:text-white">
                        <?php echo htmlspecialchars($logoTextFooter); ?></h3>
                <?php else: ?>
                    <h3 class="font-black text-2xl tracking-tighter text-zinc-900 dark:text-white">
                        <?php echo htmlspecialchars($siteNameFooter); ?></h3>
                <?php endif; ?>
            </div>
            <?php if (!empty($footerDescription)): ?>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed max-w-lg">
                    <?php echo htmlspecialchars($footerDescription); ?>
                </p>
            <?php endif; ?>
        </div>

        <!-- Meio: Grid de Menus Dinâmicos (Até 5 Colunas) -->
        <div class="flex flex-wrap justify-between gap-12">
            <?php foreach ($footerRoots as $root): ?>
                <div class="min-w-[150px] max-w-xs space-y-6">
                    <h4 class="text-sm font-black text-primary-600 dark:text-primary-400 uppercase tracking-widest italic">
                        <?php echo htmlspecialchars($root['titulo']); ?></h4>
                    <ul class="space-y-3">
                        <?php if (isset($footerSubmenus[$root['id']])): ?>
                            <?php foreach ($footerSubmenus[$root['id']] as $sub): ?>
                                <li>
                                    <a href="<?php echo htmlspecialchars($sub['url']); ?>"
                                        target="<?php echo htmlspecialchars($sub['target'] ?? '_self'); ?>"
                                        class="text-sm font-medium text-slate-600 dark:text-slate-400 dark:transition-colors">
                                        <?php echo htmlspecialchars($sub['titulo']); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li>
                                <a href="<?php echo htmlspecialchars($root['url']); ?>"
                                    target="<?php echo htmlspecialchars($root['target'] ?? '_self'); ?>"
                                    class="text-sm font-medium text-slate-600 dark:text-slate-400 dark:transition-colors">
                                    <?php echo htmlspecialchars($root['titulo']); ?>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Rodapé Final: Copyright e Social -->
        <div
            class="mt-20 pt-8 border-t border-slate-100 dark:border-slate-800 flex flex-col md:flex-row justify-between items-center gap-8 pb-16 md:pb-0">
            <div class="flex flex-col md:flex-row items-center gap-4 text-center md:text-left">
                <p class="text-xs font-bold text-slate-500 dark:text-slate-400">
                    &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($siteNameFooter); ?>.
                    <?php echo __('footer_copy'); ?>
                </p>
                <span class="hidden md:inline text-slate-300">|</span>
                <p class="text-[10px] text-slate-400 uppercase font-black tracking-tighter">
                    Knowledge Base Professional
                </p>
            </div>

            <!-- Redes Sociais -->
            <?php if (!empty($sociaisFooter)): ?>
                <div class="flex flex-wrap justify-center md:justify-end gap-6 md:gap-4 px-6">
                    <?php foreach ($sociaisFooter as $sf): ?>
                        <a href="<?php echo htmlspecialchars($sf['url']); ?>" target="_blank"
                            title="<?php echo htmlspecialchars($sf['nome']); ?>"
                            class="text-slate-500 dark:transition-all transform hover:scale-110">
                            <?php if (strpos($sf['icone'], 'fa-') !== false): ?>
                                <i class="<?php echo htmlspecialchars($sf['icone']); ?> text-xl"></i>
                            <?php else: ?>
                                <i data-lucide="<?php echo htmlspecialchars($sf['icone']); ?>" class="w-5 h-5"></i>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</footer>

<!-- Floating Back to Top Button -->
<button id="backToTop" onclick="window.scrollTo({top: 0, behavior: 'smooth'})"
    class="fixed bottom-6 right-6 md:bottom-10 md:right-10 z-50 p-4 rounded-2xl bg-white dark:bg-slate-800 shadow-2xl border border-slate-200 dark:border-slate-700 transition-all duration-500 transform translate-y-20 opacity-0 pointer-events-none hover:border-primary-500 dark:hover:border-primary-400 group hover:-translate-y-1">
    <div class="text-primary-600 dark:text-primary-400 group-hover:scale-110 transition-transform">
        <i data-lucide="arrow-up" class="w-6 h-6"></i>
    </div>
</button>

<script>
    // Inicializar ícones Lucide
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // Converter links de delete (GET) em formulários POST para segurança
    document.querySelectorAll('a[href*="/delete"]').forEach(function(link) {
        var href = link.getAttribute('href');
        if (href && (href.includes('csrf_token') || href.includes('/delete'))) {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                var url = new URL(this.href, window.location.origin);
                var form = document.createElement('form');
                form.method = 'POST';
                form.action = url.pathname;
                form.style.display = 'none';
                url.searchParams.forEach(function(value, key) {
                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = key;
                    input.value = value;
                    form.appendChild(input);
                });
                document.body.appendChild(form);
                form.submit();
            });
        }
    });

    // Lógica do botão Voltar ao Topo flutuante
    window.addEventListener('scroll', function () {
        const btn = document.getElementById('backToTop');
        const scrollHeight = document.documentElement.scrollHeight;
        const scrollPos = window.innerHeight + window.pageYOffset;

        // Aparece quando o usuário rola mais da metade da página
        if (scrollPos > (scrollHeight / 2)) {
            btn.classList.remove('translate-y-20', 'opacity-0', 'pointer-events-none');
        } else {
            btn.classList.add('translate-y-20', 'opacity-0', 'pointer-events-none');
        }
    });
</script>

