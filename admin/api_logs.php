<?php
require_once '../includes/functions.php';
require_once '../includes/auth.php';
verificarAdmin();

$siteName = getConfig('site_name', 'Evo KB');

// Pagination
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$stmtTotal = $pdo->query("SELECT COUNT(*) FROM api_integration_logs");
$totalLogs = $stmtTotal->fetchColumn();
$totalPages = ceil($totalLogs / $limit);

$stmt = $pdo->prepare("SELECT * FROM api_integration_logs ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('api_logs_title'); ?> - <?php echo htmlspecialchars($siteName); ?></title>
    <link href="<?php echo BASE_URL; ?>assets/style.css" rel="stylesheet">
    <script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/lucide/lucide.min.js"></script>
    <link href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/css/app.css" rel="stylesheet">
</head>
<body class="bg-slate-50 dark:bg-zinc-950 text-zinc-900 dark:text-slate-100 transition-colors duration-300">

    <?php include '../includes/navbar.php'; ?>

    <main class="w-full px-4 py-12">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-10">
            <div>
                <h1 class="text-4xl font-black tracking-tighter uppercase italic"><?php echo __('api_logs_header'); ?></h1>
                <p class="text-slate-500 italic mt-2"><?php echo __('api_logs_subtitle'); ?></p>
            </div>
            <div class="flex gap-3">
                <a href="settings.php#api" class="px-6 py-3 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-slate-800 rounded-xl font-bold text-sm shadow-sm hover:bg-slate-50 transition-all flex items-center gap-2">
                    <i data-lucide="settings" class="w-4 h-4"></i> <?php echo __('api_logs_btn_config'); ?>
                </a>
            </div>
        </div>

        <div class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 overflow-hidden">
            <!-- Mobile List (Cards) -->
            <div class="grid grid-cols-1 divide-y divide-slate-100 dark:divide-slate-800 sm:hidden">
                <?php if (empty($logs)): ?>
                    <div class="px-6 py-12 text-center text-slate-500 italic text-sm">
                        <?php echo __('api_logs_no_records'); ?>
                    </div>
                <?php endif; ?>
                <?php foreach ($logs as $log): ?>
                    <div class="p-6 space-y-4">
                        <div class="flex justify-between items-start gap-4">
                            <div class="flex-1">
                                <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest block mb-1"><?php echo __('api_logs_th_datetime'); ?></span>
                                <h3 class="font-bold text-zinc-900 dark:text-white leading-tight">
                                    <?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?>
                                </h3>
                            </div>
                            <?php if ($log['status'] === 'success'): ?>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 text-[9px] font-black uppercase tracking-tighter shrink-0">
                                    <i data-lucide="check-circle" class="w-3 h-3"></i> <?php echo __('api_logs_status_success'); ?>
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400 text-[9px] font-black uppercase tracking-tighter shrink-0">
                                    <i data-lucide="alert-circle" class="w-3 h-3"></i> <?php echo __('api_logs_status_error'); ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="flex items-center justify-between py-2 border-y border-slate-50 dark:border-slate-800">
                            <div>
                                <p class="text-[10px] font-black uppercase text-slate-400 tracking-widest"><?php echo __('api_logs_th_external_id'); ?></p>
                                <p class="text-sm font-mono font-bold text-primary-600"><?php echo htmlspecialchars($log['external_id'] ?? '---'); ?></p>
                            </div>
                            <div class="text-right">
                                <p class="text-[10px] font-black uppercase text-slate-400 tracking-widest">IP</p>
                                <p class="text-xs font-mono text-slate-500"><?php echo htmlspecialchars($log['ip_address']); ?></p>
                            </div>
                        </div>

                        <div class="space-y-1">
                            <p class="text-[10px] font-black uppercase text-slate-400 tracking-widest"><?php echo __('api_logs_th_message'); ?></p>
                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed italic">
                                <?php echo htmlspecialchars($log['message']); ?>
                            </p>
                        </div>

                        <div class="flex justify-end pt-2">
                            <button data-payload="<?php echo htmlspecialchars(json_encode($log['payload']), ENT_QUOTES, 'UTF-8'); ?>" data-ip="<?php echo htmlspecialchars($log['ip_address'], ENT_QUOTES, 'UTF-8'); ?>" onclick="showPayload(this.dataset.payload, this.dataset.ip)"
                                    class="flex items-center gap-2 px-6 py-3 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-xl font-black text-[10px] uppercase tracking-widest hover:text-white transition-all">
                                <i data-lucide="eye" class="w-4 h-4"></i> <?php echo __('api_logs_btn_details'); ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Desktop Table -->
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800">
                            <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-400"><?php echo __('api_logs_th_datetime'); ?></th>
                            <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-400"><?php echo __('api_logs_th_status'); ?></th>
                            <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-400"><?php echo __('api_logs_th_external_id'); ?></th>
                            <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-400"><?php echo __('api_logs_th_message'); ?></th>
                            <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-400 text-right"><?php echo __('api_logs_th_actions'); ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-slate-400 italic"><?php echo __('api_logs_no_records'); ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($logs as $log): ?>
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                                <td class="px-6 py-4 font-medium"><?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?></td>
                                <td class="px-6 py-4">
                                    <?php if ($log['status'] === 'success'): ?>
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 text-[10px] font-black uppercase tracking-tighter">
                                            <i data-lucide="check-circle" class="w-3 h-3"></i> <?php echo __('api_logs_status_success'); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400 text-[10px] font-black uppercase tracking-tighter">
                                            <i data-lucide="alert-circle" class="w-3 h-3"></i> <?php echo __('api_logs_status_error'); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 font-mono font-bold text-primary-600"><?php echo htmlspecialchars($log['external_id'] ?? '---'); ?></td>
                                <td class="px-6 py-4 text-slate-500 dark:text-slate-400"><?php echo htmlspecialchars($log['message']); ?></td>
                                <td class="px-6 py-4 text-right">
                                    <button data-payload="<?php echo htmlspecialchars(json_encode($log['payload']), ENT_QUOTES, 'UTF-8'); ?>" data-ip="<?php echo htmlspecialchars($log['ip_address'], ENT_QUOTES, 'UTF-8'); ?>" onclick="showPayload(this.dataset.payload, this.dataset.ip)" class="p-2 bg-slate-100 dark:bg-slate-800 hover:text-white rounded-lg transition-all" title="<?php echo __('api_logs_btn_details'); ?>">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="flex justify-center gap-2 mt-8">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>" class="w-10 h-10 flex items-center justify-center rounded-xl font-bold transition-all <?php echo $i === $page ? 'bg-primary-600 text-white shadow-lg shadow-primary-500/30' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-slate-800 hover:bg-slate-50'; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
        <!-- Painel Inline Full-Width: Detalhes do Payload (Zero Popup — GEMINI.md) -->
        <div id="payloadModal" class="hidden w-full mt-8 bg-white dark:bg-zinc-900 rounded-3xl shadow-sm p-6 md:p-8 ring-1 ring-primary-500/30 border border-slate-200 dark:border-zinc-800">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-black italic flex items-center gap-2">
                    <i data-lucide="code" class="text-primary-600"></i> <?php echo __('api_logs_modal_title'); ?>
                </h3>
                <button type="button" onclick="closeModal()" class="p-2 rounded-xl text-slate-400 hover:text-rose-500 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="space-y-4">
                <div>
                    <p class="text-[10px] font-black uppercase text-slate-400 mb-1 tracking-widest"><?php echo __('api_logs_modal_ip'); ?></p>
                    <code id="modalIp" class="px-2 py-1 bg-slate-100 dark:bg-slate-800 rounded font-mono text-sm"></code>
                </div>
                <div>
                    <p class="text-[10px] font-black uppercase text-slate-400 mb-1 tracking-widest"><?php echo __('api_logs_modal_payload'); ?></p>
                    <pre id="modalPayload" class="w-full p-4 bg-slate-100 text-slate-800 dark:bg-zinc-950 dark:text-emerald-400 rounded-2xl font-mono text-xs overflow-auto max-h-96 custom-scrollbar border border-slate-200 dark:border-zinc-800"></pre>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <button type="button" onclick="closeModal()" class="px-6 py-3 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 rounded-2xl font-black uppercase text-xs tracking-widest transition-all"><?php echo __('btn_close'); ?></button>
            </div>
        </div>
    </main>

    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }
    </style>

    <script>
        lucide.createIcons();

        function showPayload(payload, ip) {
            document.getElementById('modalIp').textContent = ip;
            try {
                const json = JSON.parse(payload);
                document.getElementById('modalPayload').textContent = JSON.stringify(json, null, 2);
            } catch(e) {
                document.getElementById('modalPayload').textContent = payload || "<?php echo __('api_logs_no_payload'); ?>";
            }
            const panel = document.getElementById('payloadModal');
            panel.classList.remove('hidden');
            panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        function closeModal() {
            document.getElementById('payloadModal').classList.add('hidden');
        }
    </script>
</body>
</html>

