<?php
require_once '../includes/auth.php';
verificarAdmin(); 
require_once '../config/db.php';
require_once '../includes/functions.php';

// Expurgo de logs movido para worker CLI (scripts/purge_logs.php) — zero DELETE em rotas GET
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 50;
$offset = ($page - 1) * $perPage;

$busca = isset($_GET['q']) ? trim($_GET['q']) : '';
$tipoFiltro = isset($_GET['type']) ? $_GET['type'] : '';

// Construir a Query com Filtros
$queryStr = " FROM logs WHERE 1=1";
$params = [];

if (!empty($busca)) {
    $queryStr .= " AND (detalhes LIKE :q OR acao LIKE :q OR usuario_nome LIKE :q)";
    $params[':q'] = "%$busca%";
}

if (!empty($tipoFiltro)) {
    if ($tipoFiltro === 'DELETE') $queryStr .= " AND acao LIKE '%DELETE%'";
    elseif ($tipoFiltro === 'UPDATE') $queryStr .= " AND (acao LIKE '%UPDATE%' OR acao LIKE '%EDIT%')";
    elseif ($tipoFiltro === 'CREATE') $queryStr .= " AND (acao LIKE '%CREATE%' OR acao LIKE '%CRIACAO%')";
    elseif ($tipoFiltro === 'LOGIN') $queryStr .= " AND acao LIKE '%LOGIN%'";
}

// Totais filtrados
$stmtTotal = $pdo->prepare("SELECT COUNT(*)" . $queryStr);
$stmtTotal->execute($params);
$totalLogs = $stmtTotal->fetchColumn();
$totalPages = ceil($totalLogs / $perPage);

// Buscar logs
$sql = "SELECT *" . $queryStr . " ORDER BY data_hora DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$siteName = getConfig('site_name', 'Evo KB');
?>
<!DOCTYPE html>
<html lang="pt-BR" class="antialiased">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('logs_page_title'); ?> - <?php echo htmlspecialchars($siteName); ?></title>
    <link href="<?php echo BASE_URL; ?>assets/style.css" rel="stylesheet">
    <script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/lucide/lucide.min.js"></script>
    <link href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/css/app.css" rel="stylesheet">
    <script>
        window.tailwind = window.tailwind || {}; window.tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: { 50: '#eff6ff', 100: '#dbeafe', 200: '#bfdbfe', 300: '#93c5fd', 400: '#60a5fa', 500: '#3b82f6', 600: '#2563eb', 700: '#1d4ed8', 800: '#1e40af', 900: '#1e3a8a', 950: '#172554' }
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen bg-slate-50 dark:bg-zinc-950 text-zinc-900 dark:text-slate-100 transition-colors duration-300">

<?php include '../includes/navbar.php'; ?>

<main class="w-full px-4 sm:px-6 lg:px-8 py-8 md:py-12">
    
    <!-- Cabeçalho e Pesquisa -->
    <div class="mb-8 md:mb-10 flex flex-col xl:flex-row justify-between items-start xl:items-end gap-6">
        <div class="flex-1">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rose-500/10 text-rose-500 text-[10px] font-black uppercase tracking-widest mb-4 border border-rose-500/20">
                <i data-lucide="shield-check" class="w-3 h-3"></i>
                <?php echo __('logs_badge_title'); ?>
            </div>
            <h1 class="text-3xl md:text-4xl font-black text-zinc-900 dark:text-white tracking-tighter uppercase italic"><?php echo __('logs_header_title'); ?></h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 italic"><?php echo __('logs_header_subtitle'); ?></p>
        </div>

        <form method="GET" class="w-full xl:w-auto flex flex-col sm:flex-row gap-3">
            <div class="relative flex-grow">
                <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                <input type="text" name="q" value="<?php echo htmlspecialchars($busca); ?>" placeholder="<?php echo __('logs_search_placeholder'); ?>" 
                       class="w-full sm:w-80 pl-11 pr-4 py-3 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-zinc-900 outline-none focus:ring-2 focus:ring-primary-500 transition-all font-medium text-sm">
            </div>
            
            <input type="hidden" name="type" value="<?php echo htmlspecialchars($tipoFiltro); ?>">
            
            <?php if(!empty($busca) || !empty($tipoFiltro)): ?>
                <a href="admin_logs.php" class="px-4 py-3 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-500 hover:text-rose-500 transition-colors" title="<?php echo __('logs_btn_clear_filters'); ?>">
                    <i data-lucide="filter-x" class="w-5 h-5"></i>
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Filtros de Tipo Rápido -->
    <div class="flex flex-wrap gap-2 mb-8">
        <a href="?q=<?php echo urlencode($busca); ?>&type=" 
           class="px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest border transition-all <?php echo $tipoFiltro === '' ? 'bg-zinc-900 text-white border-zinc-900' : 'bg-white dark:bg-zinc-900 border-slate-200 dark:border-slate-800 text-slate-400 hover:border-primary-500'; ?>"><?php echo __('logs_filter_all'); ?></a>
        
        <a href="?q=<?php echo urlencode($busca); ?>&type=DELETE" 
           class="px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest border transition-all <?php echo $tipoFiltro === 'DELETE' ? 'bg-red-600 text-white border-red-600 shadow-lg shadow-red-500/20' : 'bg-white dark:bg-zinc-900 border-slate-200 dark:border-slate-800 text-red-500/70 hover:bg-red-50'; ?>"><?php echo __('logs_filter_deletes'); ?></a>
        
        <a href="?q=<?php echo urlencode($busca); ?>&type=UPDATE" 
           class="px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest border transition-all <?php echo $tipoFiltro === 'UPDATE' ? 'bg-amber-500 text-white border-amber-500 shadow-lg shadow-amber-500/20' : 'bg-white dark:bg-zinc-900 border-slate-200 dark:border-slate-800 text-amber-500/70 hover:bg-amber-50'; ?>"><?php echo __('logs_filter_updates'); ?></a>
        
        <a href="?q=<?php echo urlencode($busca); ?>&type=CREATE" 
           class="px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest border transition-all <?php echo $tipoFiltro === 'CREATE' ? 'bg-blue-600 text-white border-blue-600 shadow-lg shadow-blue-500/20' : 'bg-white dark:bg-zinc-900 border-slate-200 dark:border-slate-800 text-blue-500/70 hover:bg-blue-50'; ?>"><?php echo __('logs_filter_creates'); ?></a>
        
        <a href="?q=<?php echo urlencode($busca); ?>&type=LOGIN" 
           class="px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest border transition-all <?php echo $tipoFiltro === 'LOGIN' ? 'bg-emerald-600 text-white border-emerald-600 shadow-lg shadow-emerald-500/20' : 'bg-white dark:bg-zinc-900 border-slate-200 dark:border-slate-800 text-emerald-500/70 hover:bg-emerald-50'; ?>"><?php echo __('logs_filter_logins'); ?></a>
    </div>

    <div class="bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 overflow-hidden">
        <!-- Mobile List (Cards) -->
        <div class="grid grid-cols-1 divide-y divide-slate-100 dark:divide-slate-800 sm:hidden">
            <?php if (empty($logs)): ?>
                <div class="px-6 py-12 text-center text-slate-500 italic text-sm">
                    <?php echo __('logs_no_records'); ?>
                </div>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <div class="p-6 space-y-4">
                        <div class="flex justify-between items-start gap-4">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-[10px] font-black text-slate-500 uppercase">
                                    <?php echo substr($log['usuario_nome'], 0, 1); ?>
                                </div>
                                <div>
                                    <h3 class="font-bold text-zinc-900 dark:text-white leading-tight">
                                        <?php echo htmlspecialchars($log['usuario_nome']); ?>
                                    </h3>
                                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mt-0.5">
                                        <?php echo formatarData($log['data_hora']); ?>
                                    </p>
                                </div>
                            </div>
                            <?php 
                                $badgeClass = 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400';
                                $acaoLimpa = str_replace(['log_', '_'], ['', ' '], $log['acao']);
                                $acaoFormatada = ucwords(strtolower($acaoLimpa));

                                if (strpos($log['acao'], 'LOGIN') !== false) $badgeClass = 'bg-emerald-500 text-white';
                                elseif (strpos($log['acao'], 'DELETE') !== false) $badgeClass = 'bg-red-600 text-white';
                                elseif (strpos($log['acao'], 'UPDATE') !== false || strpos($log['acao'], 'EDIT') !== false) $badgeClass = 'bg-amber-500 text-white';
                                elseif (strpos($log['acao'], 'CREATE') !== false) $badgeClass = 'bg-primary-600 text-white';
                            ?>
                            <span class="inline-flex px-2 py-1 rounded-md text-[9px] font-black uppercase tracking-tighter <?php echo $badgeClass; ?> shrink-0">
                                <?php echo htmlspecialchars($acaoFormatada); ?>
                            </span>
                        </div>
                        
                        <div class="p-4 bg-slate-50 dark:bg-slate-800/50 rounded-2xl border border-slate-100 dark:border-slate-800">
                            <p class="text-xs text-slate-600 dark:text-slate-300 font-medium italic leading-relaxed">
                                "<?php echo htmlspecialchars($log['detalhes']); ?>"
                            </p>
                        </div>
                        
                        <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100/50 dark:bg-slate-800 text-[10px] text-slate-400 font-mono w-fit">
                            <i data-lucide="globe" class="w-3 h-3"></i>
                            <?php echo htmlspecialchars($log['ip_origem']); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Desktop Table -->
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-6 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400 border-b border-slate-100 dark:border-slate-800"><?php echo __('logs_th_datetime'); ?></th>
                        <th class="px-6 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400 border-b border-slate-100 dark:border-slate-800"><?php echo __('logs_th_user'); ?></th>
                        <th class="px-6 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400 border-b border-slate-100 dark:border-slate-800 text-center"><?php echo __('logs_th_action'); ?></th>
                        <th class="px-6 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400 border-b border-slate-100 dark:border-slate-800"><?php echo __('logs_th_details'); ?></th>
                        <th class="px-6 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400 border-b border-slate-100 dark:border-slate-800"><?php echo __('logs_th_ip'); ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="5" class="px-6 py-20 text-center text-slate-400 font-bold italic"><?php echo __('logs_no_records'); ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors group">
                            <td class="px-6 py-4 text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap font-bold">
                                <?php echo formatarData($log['data_hora']); ?>
                                <span class="block text-[10px] opacity-50">
                                    <?php 
                                    $fmt = getConfig('date_format', 'd/m/Y') !== 'd/m/Y' ? 'h:i:s A' : 'H:i:s';
                                    echo date($fmt, strtotime($log['data_hora'])); 
                                    ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-[10px] font-black text-slate-500 uppercase"><?php echo substr($log['usuario_nome'], 0, 1); ?></div>
                                    <div class="text-sm font-black text-zinc-900 dark:text-white tracking-tight"><?php echo htmlspecialchars($log['usuario_nome']); ?></div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <?php 
                                    $badgeClass = 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400';
                                    $acaoLimpa = str_replace(['log_', '_'], ['', ' '], $log['acao']);
                                    $acaoFormatada = ucwords(strtolower($acaoLimpa));

                                    if (strpos($log['acao'], 'LOGIN') !== false) $badgeClass = 'bg-emerald-500 text-white';
                                    elseif (strpos($log['acao'], 'DELETE') !== false) $badgeClass = 'bg-red-600 text-white';
                                    elseif (strpos($log['acao'], 'UPDATE') !== false || strpos($log['acao'], 'EDIT') !== false) $badgeClass = 'bg-amber-500 text-white';
                                    elseif (strpos($log['acao'], 'CREATE') !== false) $badgeClass = 'bg-primary-600 text-white';
                                ?>
                                <span class="inline-flex px-2 py-1 rounded-md text-[9px] font-black uppercase tracking-tighter <?php echo $badgeClass; ?> shadow-sm">
                                    <?php echo htmlspecialchars($acaoFormatada); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="max-w-md">
                                    <p class="text-xs text-slate-600 dark:text-slate-300 font-medium break-words italic leading-relaxed">
                                        "<?php echo htmlspecialchars($log['detalhes']); ?>"
                                    </p>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="inline-flex items-center gap-1.5 px-2 py-1 rounded bg-slate-100 dark:bg-slate-800 text-[10px] text-slate-500 font-mono">
                                    <i data-lucide="globe" class="w-3 h-3"></i>
                                    <?php echo htmlspecialchars($log['ip_origem']); ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Paginação -->
    <?php if ($totalPages > 1): ?>
    <nav class="mt-10 flex justify-center">
        <ul class="flex items-center gap-2">
            <?php 
            $queryParams = $_GET;
            unset($queryParams['page']);
            $urlBase = "?" . http_build_query($queryParams) . "&page=";

            if ($page > 1): ?>
                <li><a class="w-10 h-10 flex items-center justify-center rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-slate-800 text-slate-400 hover:border-primary-500 transition-all shadow-sm" href="<?php echo $urlBase; ?>1"><i data-lucide="chevrons-left" class="w-4 h-4"></i></a></li>
            <?php endif; ?>

            <?php 
            $start = max(1, $page - 2);
            $end = min($totalPages, $page + 2);
            for ($i = $start; $i <= $end; $i++): ?>
                <li>
                    <a class="w-10 h-10 flex items-center justify-center rounded-xl text-sm font-black transition-all <?php echo $page == $i ? 'bg-primary-600 text-white shadow-lg shadow-primary-500/30' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-slate-800 text-slate-500 hover:border-primary-500'; ?>" href="<?php echo $urlBase . $i; ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <li><a class="w-10 h-10 flex items-center justify-center rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-slate-800 text-slate-400 hover:border-primary-500 transition-all shadow-sm" href="<?php echo $urlBase . $totalPages; ?>"><i data-lucide="chevrons-right" class="w-4 h-4"></i></a></li>
            <?php endif; ?>
        </ul>
    </nav>
    <?php endif; ?>
</main>

<script>
    lucide.createIcons();
</script>
</body>
</html>

