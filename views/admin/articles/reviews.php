<div class="w-full px-4 sm:px-6 lg:px-8 py-8 md:py-10">
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl md:text-3xl font-black tracking-tight uppercase italic text-zinc-900 dark:text-white">
                Fila de Aprovação Editorial
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Artigos com status <code>revisao_pendente</code> aguardando revisão administrativa.
            </p>
        </div>
        <a href="<?php echo BASE_URL; ?>admin/articles"
            class="px-4 py-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-sm font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-zinc-800 transition-colors">
            Voltar para artigos
        </a>
    </div>

    <?php if (($_GET['msg'] ?? '') === 'approved'): ?>
        <div class="mb-6 p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-sm font-bold">
            Artigo aprovado, publicado e autor notificado.
        </div>
    <?php elseif (($_GET['msg'] ?? '') === 'rejected'): ?>
        <div class="mb-6 p-4 rounded-2xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-amber-700 dark:text-amber-300 text-sm font-bold">
            Artigo devolvido para rascunho e autor notificado.
        </div>
    <?php endif; ?>

    <?php if (empty($pendentes)): ?>
        <div class="bg-white dark:bg-zinc-900 rounded-3xl p-12 text-center border border-slate-200 dark:border-zinc-800">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 mb-4">
                <i data-lucide="check-circle-2" class="w-7 h-7"></i>
            </div>
            <h2 class="text-lg font-bold text-zinc-900 dark:text-white">Nenhum artigo pendente</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Todos os artigos enviados por editores foram revisados.</p>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($pendentes as $item): ?>
                <div class="bg-white dark:bg-zinc-900 rounded-2xl p-6 border border-slate-200 dark:border-zinc-800 shadow-sm space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300 font-bold uppercase text-[10px]">
                                    Revisão pendente
                                </span>
                                <?php if (!empty($item['categoria_nome'])): ?>
                                    <span><?php echo htmlspecialchars($item['categoria_nome']); ?></span>
                                    <span>•</span>
                                <?php endif; ?>
                                <span>Autor: <?php echo htmlspecialchars($item['autor_nome_completo'] ?: $item['autor_nome'] ?: 'Desconhecido'); ?></span>
                                <span>•</span>
                                <span><?php echo formatarData($item['data_criacao'], true); ?></span>
                            </div>
                            <h2 class="text-xl font-bold text-zinc-900 dark:text-white">
                                <?php echo htmlspecialchars($item['titulo']); ?>
                            </h2>
                            <?php if (!empty($item['resumo'])): ?>
                                <p class="text-sm text-slate-600 dark:text-slate-400">
                                    <?php echo htmlspecialchars($item['resumo']); ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <a href="<?php echo BASE_URL; ?>admin/articles/edit?id=<?php echo (int) $item['id']; ?>"
                                class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-slate-200 text-xs font-bold hover:bg-slate-200 dark:hover:bg-zinc-700 transition-colors">
                                Revisar conteúdo
                            </a>
                            <form method="POST" action="<?php echo BASE_URL; ?>admin/articles/approve" class="inline"
                                onsubmit="return confirm('Aprovar e publicar este artigo imediatamente?');">
                                <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>">
                                <button type="submit"
                                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black uppercase tracking-wider transition-colors">
                                    Aprovar e publicar
                                </button>
                            </form>
                        </div>
                    </div>

                    <form method="POST" action="<?php echo BASE_URL; ?>admin/articles/reject"
                        class="pt-4 border-t border-slate-100 dark:border-zinc-800 flex flex-col sm:flex-row gap-3">
                        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>">
                        <input type="text" name="motivo" maxlength="500" placeholder="Motivo da devolução (opcional, enviado ao editor)..."
                            class="flex-1 px-4 py-2 rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 text-sm text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-rose-500">
                        <button type="submit"
                            class="px-4 py-2 rounded-xl bg-rose-50 dark:bg-rose-900/20 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 text-xs font-black uppercase tracking-wider hover:bg-rose-100 dark:hover:bg-rose-900/40 transition-colors">
                            Rejeitar (voltar p/ rascunho)
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
