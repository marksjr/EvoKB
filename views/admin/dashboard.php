<div class="w-full px-4 py-8 md:py-12">

    <!-- Topo: Status em Tempo Real -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 mb-8 md:mb-12">
        <div>
            <h1 class="text-3xl md:text-4xl font-black tracking-tighter uppercase italic"><?php echo __('dash_title'); ?></h1>
            <div class="flex flex-wrap items-center gap-4 mt-2">
                <div
                    class="flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/10 text-emerald-500 text-[10px] font-black uppercase tracking-widest border border-emerald-500/20">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                    <?php echo $onlineCount; ?> <?php echo __("dash_online_users"); ?>
                </div>
                <div class="text-xs text-slate-400 font-medium italic"><?php echo date('d/m/Y H:i'); ?></div>
            </div>
        </div>
        <div class="flex flex-wrap gap-3">
            <?php if ($pending['count'] > 0): ?>
                <div
                    class="flex items-center gap-2 bg-amber-500 text-white px-4 py-2 rounded-xl text-sm font-black shadow-lg shadow-amber-500/20 animate-bounce">
                    <i data-lucide="shield-alert" class="w-4 h-4"></i>
                    <?php echo $pending['count']; ?>     <?php echo __("dash_pending_reviews"); ?>
                </div>
            <?php endif; ?>
            <div
                class="flex items-center gap-2 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-slate-800 px-4 py-2 rounded-xl text-sm font-black shadow-sm">
                <span
                    class="text-[10px] text-slate-400 uppercase mr-1"><?php echo __("dash_approval_rate"); ?></span>
                <?php echo $taxaAprovacao; ?>%
            </div>
            <div
                class="flex items-center gap-2 bg-primary-600 text-white px-4 py-2 rounded-xl text-sm font-black shadow-lg shadow-primary-500/20">
                <span
                    class="text-[10px] opacity-75 uppercase mr-1"><?php echo __("dash_search_efficiency"); ?></span>
                <?php echo $searchMetrics['taxaSucesso']; ?>%
            </div>
        </div>
    </div>

    <!-- Alertas de Segurança -->
    <?php if (!empty($securityWarnings)): ?>
        <div class="mb-10 space-y-4">
            <?php foreach ($securityWarnings as $warning): ?>
                <div
                    class="p-6 bg-rose-500 text-white rounded-[2rem] shadow-xl shadow-rose-500/20 flex flex-col md:flex-row items-center gap-4 md:gap-6 animate-pulse border-2 border-white/20">
                    <div class="w-12 h-12 md:w-16 md:h-16 rounded-2xl bg-white/20 flex items-center justify-center shrink-0">
                        <i data-lucide="shield-alert" class="w-6 h-6 md:w-8 md:h-8"></i>
                    </div>
                    <div class="text-center md:text-left">
                        <h3 class="text-xl font-black uppercase italic tracking-tighter mb-1"><?php echo __("dash_security_alert_title"); ?></h3>
                        <p class="font-bold opacity-90"><?php echo htmlspecialchars($warning); ?></p>
                    </div>
                    <div class="md:ml-auto w-full md:w-auto">
                        <a href="<?php echo BASE_URL; ?>admin/users"
                            class="block text-center px-6 py-3 bg-white text-rose-600 rounded-xl font-black text-xs uppercase hover:bg-rose-50 transition-all shadow-lg"><?php echo __("dash_fix_security"); ?></a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- CARDS DE MÉTRICAS -->
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4 md:gap-6 mb-10">
        <div
            class="bg-white dark:bg-zinc-900 p-6 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 border-b-4 border-primary-500">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">
                <?php echo __("dash_card_articles"); ?>
            </p>
            <p class="text-3xl font-black tracking-tighter"><?php echo $stats['totalArtigos']; ?></p>
        </div>
        <div
            class="bg-white dark:bg-zinc-900 p-6 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 border-b-4 border-primary-500">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">
                <?php echo __("dash_card_reads"); ?>
            </p>
            <p class="text-3xl font-black tracking-tighter"><?php echo number_format($stats['totalViews']); ?></p>
        </div>
        <div
            class="bg-white dark:bg-zinc-900 p-6 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 border-b-4 border-emerald-500">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">
                <?php echo __("dash_card_users"); ?>
            </p>
            <p class="text-3xl font-black tracking-tighter"><?php echo $stats['totalUsuarios']; ?></p>
        </div>
        <div
            class="bg-white dark:bg-zinc-900 p-6 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 border-b-4 border-amber-500">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">
                <?php echo __("dash_card_feedbacks"); ?>
            </p>
            <p class="text-3xl font-black tracking-tighter"><?php echo $stats['totalFeedbacks']; ?></p>
        </div>
        <div
            class="bg-white dark:bg-zinc-900 p-6 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 border-b-4 border-rose-500">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">
                <?php echo __("menu_comments"); ?>
            </p>
            <p class="text-3xl font-black tracking-tighter"><?php echo $stats['totalComentarios']; ?></p>
        </div>
        <div
            class="bg-white dark:bg-zinc-900 p-6 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 border-b-4 border-sky-500">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">
                <?php echo __("dash_card_storage"); ?>
            </p>
            <p class="text-xl font-black tracking-tighter"><?php echo $storage; ?></p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-10">
        <!-- Gráfico de Tendência -->
        <div
            class="lg:col-span-2 bg-white dark:bg-zinc-900 p-8 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30">
            <div class="flex items-center justify-between mb-8">
                <h3 class="font-black text-lg uppercase italic tracking-tighter">
                    <?php echo __("dash_weekly_engagement"); ?>
                </h3>
                <div class="flex items-center gap-4 text-[10px] font-bold uppercase">
                    <span class="flex items-center gap-1.5"><span
                            class="w-2 h-2 rounded-full bg-primary-500"></span>
                        <?php echo __("dash_chart_access"); ?></span>
                    <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-slate-300"></span>
                        <?php echo __("dash_chart_searches"); ?></span>
                </div>
            </div>
            <div style="position: relative; height:300px;">
                <canvas id="activityChart"></canvas>
            </div>
        </div>

        <!-- Atividade Recente -->
        <div
            class="bg-white dark:bg-zinc-900 p-8 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 flex flex-col">
            <h3 class="font-black text-lg uppercase italic tracking-tighter mb-8 flex items-center gap-2">
                <i data-lucide="list-todo" class="w-5 h-5 text-rose-500"></i>
                <?php echo __("dash_recent_activity_title"); ?>
            </h3>
            <div class="space-y-6 flex-grow overflow-y-auto max-h-[400px] pr-2">
                <?php foreach ($recentActions as $ra): ?>
                    <div class="relative pl-6 pb-2 border-l border-slate-100 dark:border-slate-800">
                        <div class="absolute -left-[5px] top-1 w-2.5 h-2.5 rounded-full bg-slate-200 dark:bg-slate-700">
                        </div>
                        <p class="text-[9px] font-black text-primary-600 uppercase mb-0.5">
                            <?php echo htmlspecialchars($ra['usuario_nome']); ?> •
                            <?php echo date('H:i', strtotime($ra['data_hora'])); ?>
                        </p>
                        <p class="text-xs font-bold text-slate-700 dark:text-slate-300">
                            <?php echo htmlspecialchars($ra['acao']); ?>
                        </p>
                        <p class="text-[10px] text-slate-400 truncate mt-0.5">
                            <?php echo htmlspecialchars($ra['detalhes']); ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
            <a href="<?php echo BASE_URL; ?>admin/logs"
                class="mt-6 text-center text-[10px] font-black uppercase text-slate-400 transition-colors"><?php echo __("dash_view_all_logs"); ?></a>
        </div>
    </div>

    <!-- Seção de Revisão Prioritária -->
    <?php if (!empty($pending['list'])): ?>
        <div
            class="mb-10 bg-amber-500/5 dark:bg-amber-500/10 border-2 border-dashed border-amber-500/20 rounded-[2rem] p-8">
            <h3
                class="font-black text-lg uppercase italic tracking-tighter mb-6 text-amber-600 flex items-center gap-2">
                <i data-lucide="eye-off" class="w-5 h-5"></i> <?php echo __("dash_awaiting_approval"); ?>
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($pending['list'] as $p): ?>
                    <div
                        class="bg-white dark:bg-zinc-900 p-4 rounded-2xl shadow-sm border border-amber-500/20 flex items-center justify-between group">
                        <span class="text-sm font-bold truncate pr-4"><?php echo htmlspecialchars($p['titulo']); ?></span>
                        <a href="<?php echo BASE_URL; ?>admin/articles/edit?id=<?php echo $p['id']; ?>"
                            class="px-3 py-1.5 bg-amber-500 text-white text-[10px] font-black rounded-lg hover:bg-amber-600 transition-all uppercase"><?php echo __("dash_btn_review"); ?></a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Rankings Secundários -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <!-- Mais Vistos -->
        <div
            class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 overflow-hidden h-[400px] flex flex-col">
            <div class="p-6 border-b border-slate-50 dark:border-slate-800 flex items-center justify-between">
                <h3 class="text-[10px] font-black uppercase tracking-widest text-slate-400">🔥
                    <?php echo __("dash_rank_views"); ?>
                </h3>
                <i data-lucide="trending-up" class="w-4 h-4 text-primary-500"></i>
            </div>
            <div class="divide-y divide-slate-50 dark:divide-slate-800 overflow-y-auto flex-grow">
                <?php foreach ($topArticles as $v): ?>
                    <a href="<?php echo BASE_URL; ?>article/<?php echo $v['slug'] ?? $v['id']; ?>"
                        class="px-6 py-4 text-xs font-bold block hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors truncate">
                        <?php echo htmlspecialchars($v['titulo']); ?>
                        <span class="text-[10px] text-slate-400 ml-1"><?php echo $v['views']; ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Gaps de Busca -->
        <div
            class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 overflow-hidden h-[400px] flex flex-col">
            <div class="p-6 border-b border-slate-50 dark:border-slate-800 flex items-center justify-between">
                <h3 class="text-[10px] font-black uppercase tracking-widest text-sky-600">🔍
                    <?php echo __("dash_rank_gaps"); ?>
                </h3>
                <i data-lucide="search-x" class="w-4 h-4 text-sky-600"></i>
            </div>
            <div class="divide-y divide-slate-50 dark:divide-slate-800 overflow-y-auto flex-grow">
                <?php if (empty($searchMetrics['gaps'])): ?>
                    <div class="px-6 py-8 text-center text-[10px] text-slate-400 italic font-bold">
                        <?php echo __("dash_no_gaps"); ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($searchMetrics['gaps'] as $g): ?>
                        <div class="px-6 py-4 text-xs font-bold text-sky-600 truncate">
                            "<?php echo htmlspecialchars($g['termo']); ?>" (<?php echo $g['qtd']; ?>)</div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Comentários Recentes -->
        <div
            class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 overflow-hidden h-[400px] flex flex-col">
            <div
                class="p-6 border-b border-slate-50 dark:border-slate-800 flex items-center justify-between bg-primary-500/5">
                <h3 class="text-[10px] font-black uppercase tracking-widest text-primary-600">💬
                    <?php echo __("menu_comments"); ?>
                </h3>
                <a href="<?php echo BASE_URL; ?>admin/comments"
                    class="text-[10px] font-bold text-slate-400 uppercase"><?php echo __("dash_link_view"); ?></a>
            </div>
            <div class="divide-y divide-slate-50 dark:divide-slate-800 overflow-y-auto flex-grow">
                <?php if (empty($recentComments)): ?>
                    <div class="px-6 py-8 text-center text-[10px] text-slate-400 italic font-bold">
                        <?php echo __("dash_no_comments"); ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentComments as $rc): ?>
                        <a href="<?php echo BASE_URL; ?>article/<?php echo $rc['artigo_id']; ?>#comment-<?php echo $rc['id']; ?>"
                            class="px-6 py-4 block hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors">
                            <p class="text-[9px] font-black text-primary-600 uppercase mb-1">
                                <?php echo htmlspecialchars($rc['usuario_nome']); ?>
                            </p>
                            <p class="text-[10px] font-bold text-slate-700 dark:text-slate-300 line-clamp-2">
                                <?php echo htmlspecialchars($rc['comentario']); ?>
                            </p>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Volume de Tráfego -->
        <div
            class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 overflow-hidden h-[400px] flex flex-col">
            <div
                class="p-6 border-b border-slate-50 dark:border-slate-800 flex items-center justify-between bg-emerald-500/5">
                <h3 class="text-[10px] font-black uppercase tracking-widest text-emerald-600">📈
                    <?php echo __("dash_traffic_volume"); ?>
                </h3>
                <i data-lucide="bar-chart" class="w-4 h-4 text-emerald-500"></i>
            </div>
            <div class="p-8 space-y-8 flex-grow flex flex-col justify-center">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-tighter">
                            <?php echo __("dash_traffic_today"); ?>
                        </p>
                        <p class="text-3xl font-black text-emerald-500 tracking-tighter"><?php echo $traffic['hoje']; ?>
                        </p>
                    </div>
                    <div
                        class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center text-emerald-600">
                        <i data-lucide="calendar"></i>
                    </div>
                </div>
                <div class="h-px bg-slate-50 dark:bg-slate-800"></div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-[9px] font-black text-slate-400 uppercase tracking-tighter mb-1">
                            <?php echo __("dash_traffic_7d"); ?>
                        </p>
                        <p class="text-xl font-black text-slate-700 dark:text-slate-300"><?php echo $traffic['semana']; ?>
                        </p>
                    </div>
                    <div>
                        <p class="text-[9px] font-black text-slate-400 uppercase tracking-tighter mb-1">
                            <?php echo __("dash_traffic_30d"); ?>
                        </p>
                        <p class="text-xl font-black text-slate-700 dark:text-slate-300"><?php echo $traffic['mes']; ?>
                        </p>
                    </div>
                </div>
                <div
                    class="mt-4 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-700">
                    <p class="text-[9px] text-slate-400 font-bold italic">Métrica baseada em IPs únicos
                        (<?php echo __("dash_traffic_metric_hint"); ?></p>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
    const ctx = document.getElementById('activityChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($trend['dias']); ?>,
            datasets: [
                {
                    label: '<?php echo __('dash_chart_label_access'); ?>',
                    data: <?php echo json_encode($trend['acessos']); ?>,
                    borderColor: '#2563eb',
                    borderWidth: 4,
                    pointRadius: 0,
                    tension: 0.4,
                    fill: true,
                    backgroundColor: 'rgba(37, 99, 235, 0.05)'
                },
                {
                    label: '<?php echo __('dash_chart_label_searches'); ?>',
                    data: <?php echo json_encode($trend['buscas']); ?>,
                    borderColor: '#94a3b8',
                    borderWidth: 2,
                    borderDash: [5, 5],
                    pointRadius: 0,
                    tension: 0.4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, border: { display: false }, grid: { color: 'rgba(0,0,0,0.03)' } },
                x: { border: { display: false }, grid: { display: false } }
            }
        }
    });
</script>

