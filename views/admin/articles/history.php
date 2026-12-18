<div class="w-full px-4 sm:px-6 lg:px-8 py-8 md:py-10">
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl md:text-3xl font-black tracking-tight uppercase italic text-zinc-900 dark:text-white">
                Histórico de Versões
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Artigo: <strong class="text-zinc-900 dark:text-white"><?php echo htmlspecialchars($artigo['titulo']); ?></strong>
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?php echo BASE_URL; ?>admin/articles/edit?id=<?php echo (int) $artigo['id']; ?>"
                class="px-4 py-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-sm font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-zinc-800 transition-colors">
                Voltar à edição
            </a>
            <a href="<?php echo BASE_URL; ?>admin/articles"
                class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-zinc-800 text-sm font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-zinc-700 transition-colors">
                Lista de artigos
            </a>
        </div>
    </div>

    <?php if (($_GET['msg'] ?? '') === 'restored'): ?>
        <div class="mb-6 p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-sm font-bold">
            Versão restaurada com sucesso! Um snapshot do conteúdo anterior foi mantido no histórico.
        </div>
    <?php endif; ?>

    <?php if (empty($versoes)): ?>
        <div class="bg-white dark:bg-zinc-900 rounded-3xl p-12 text-center border border-slate-200 dark:border-zinc-800">
            <p class="text-slate-500 dark:text-slate-400 font-medium">Nenhuma versão anterior registrada para este artigo ainda.</p>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($versoes as $v): ?>
                <div class="bg-white dark:bg-zinc-900 rounded-2xl p-6 border border-slate-200 dark:border-zinc-800 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100 dark:border-zinc-800">
                        <div>
                            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                                <span class="font-mono font-bold text-primary-600">#<?php echo (int) $v['id']; ?></span>
                                <span>•</span>
                                <span><?php echo formatarData($v['data_versao'], true); ?></span>
                                <?php if (!empty($v['autor_nome_completo']) || !empty($v['autor_nome'])): ?>
                                    <span>•</span>
                                    <span>Por <?php echo htmlspecialchars($v['autor_nome_completo'] ?: $v['autor_nome']); ?></span>
                                <?php endif; ?>
                            </div>
                            <h2 class="text-lg font-bold text-zinc-900 dark:text-white mt-1">
                                <?php echo htmlspecialchars($v['titulo']); ?>
                            </h2>
                        </div>

                        <form method="POST" action="<?php echo BASE_URL; ?>admin/articles/history/restore"
                            onsubmit="return confirm('Restaurar esta versão? O conteúdo atual será salvo como nova versão antes da substituição.');">
                            <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                            <input type="hidden" name="id" value="<?php echo (int) $artigo['id']; ?>">
                            <input type="hidden" name="restore" value="<?php echo (int) $v['id']; ?>">
                            <button type="submit"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-xs font-black uppercase tracking-wider hover:bg-amber-100 dark:hover:bg-amber-900/50 transition-colors">
                                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                                Restaurar versão
                            </button>
                        </form>
                    </div>

                    <?php if (!empty($v['resumo'])): ?>
                        <p class="text-xs text-slate-500 dark:text-slate-400 italic mt-3">
                            <?php echo htmlspecialchars($v['resumo']); ?>
                        </p>
                    <?php endif; ?>

                    <details class="mt-4">
                        <summary class="cursor-pointer text-xs font-bold text-primary-600 dark:text-primary-400 select-none">
                            Visualizar conteúdo desta versão
                        </summary>
                        <div class="mt-3 p-4 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 prose prose-sm dark:prose-invert max-w-none">
                            <?php echo sanitizeHtml((string) ($v['conteudo'] ?? '')); ?>
                        </div>
                    </details>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
