<?php
require_once 'includes/auth.php';
verificarLogin();

require_once 'config/db.php';
require_once 'includes/functions.php';

$usuario_id = $_SESSION['usuario_id'];
$msg = '';

// Processar exclusão (POST com CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    verificarCsrfToken($_POST['csrf_token'] ?? '');
    $id = (int)$_POST['delete'];
    $stmt = $pdo->prepare("DELETE FROM quick_links WHERE id = :id AND usuario_id = :uid");
    $stmt->execute([':id' => $id, ':uid' => $usuario_id]);
    header("Location: " . BASE_URL . "quick-links?msg=deleted");
    exit;
}

// Processar salvamento
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrfToken($_POST['csrf_token'] ?? '');

    $titulo = trim($_POST['titulo']);
    $url = trim($_POST['url']);
    
    if (!empty($titulo) && !empty($url)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO quick_links (usuario_id, titulo, url) VALUES (:uid, :titulo, :url)");
            $stmt->execute([':uid' => $usuario_id, ':titulo' => $titulo, ':url' => $url]);
            $link_id = $pdo->lastInsertId();

            if (isset($_POST['field_labels']) && is_array($_POST['field_labels'])) {
                foreach ($_POST['field_labels'] as $index => $label) {
                    $value = $_POST['field_values'][$index] ?? '';
                    $fieldId = $_POST['field_ids'][$index] ?? '';
                    $isPassword = (isset($_POST['field_passwords']) && in_array($fieldId, $_POST['field_passwords'])) ? 1 : 0;
                    
                    if (!empty($label)) {
                        $stmtField = $pdo->prepare("INSERT INTO quick_link_fields (quick_link_id, label, value, is_password) VALUES (:lid, :label, :value, :is_pass)");
                        $stmtField->execute([
                            ':lid' => $link_id, 
                            ':label' => $label, 
                            ':value' => $value,
                            ':is_pass' => $isPassword
                        ]);
                    }
                }
            }

            $pdo->commit();
            header("Location: " . BASE_URL . "quick-links?msg=saved");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Erro ao salvar quick links: " . $e->getMessage());
            $msg = __("ql_msg_error_save");
        }
    }
}

// Buscar links do usuário
$stmt = $pdo->prepare("SELECT * FROM quick_links WHERE usuario_id = :uid ORDER BY created_at DESC");
$stmt->execute([':uid' => $usuario_id]);
$links = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar campos para cada link
foreach ($links as $key => $link) {
    $stmtFields = $pdo->prepare("SELECT * FROM quick_link_fields WHERE quick_link_id = :lid");
    $stmtFields->execute([':lid' => $link['id']]);
    $links[$key]['fields'] = $stmtFields->fetchAll(PDO::FETCH_ASSOC);
}

$siteName = getConfig('site_name', 'Evo KB');
$siteTagline = getConfig('site_tagline', 'Central de Conhecimento');
?>
<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <?php $favicon = getConfig('favicon_url'); if($favicon): ?><link rel="shortcut icon" href="<?php echo $favicon; ?>" type="image/x-icon"><?php endif; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('menu_quick_links'); ?> - <?php echo htmlspecialchars($siteName); ?></title>
    <link href="<?php echo BASE_URL; ?>assets/style.css" rel="stylesheet">
    <link href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/css/app.css" rel="stylesheet">
</head>
<body class="bg-slate-50 dark:bg-zinc-950 text-zinc-900 dark:text-slate-100 transition-colors duration-300 flex flex-col min-h-full">

<?php include 'includes/navbar.php'; ?>

<main class="flex-grow py-8 md:py-12 px-4">
    <div class="max-w-[95%] mx-auto w-full">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-10 md:mb-12">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 text-[10px] font-black uppercase tracking-widest mb-4">
                    <i data-lucide="zap" class="w-3 h-3"></i>
                    <?php echo __('menu_quick_links'); ?>
                </div>
                <h1 class="text-3xl md:text-4xl font-black text-zinc-900 dark:text-white tracking-tight"><?php echo __('ql_title'); ?></h1>
                <p class="text-sm md:text-base text-slate-500 dark:text-slate-400 mt-2"><?php echo __('ql_subtitle'); ?></p>
            </div>
            <div class="flex flex-col sm:flex-row gap-3">
                <a href="<?php echo BASE_URL; ?>" class="w-full sm:w-auto px-6 py-3 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 font-bold hover:bg-slate-50 transition-all flex items-center justify-center gap-2">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> <?php echo __('ql_btn_voltar'); ?>
                </a>
                <button onclick="document.getElementById('modalAdd').classList.remove('hidden')" class="w-full sm:w-auto px-6 py-3 rounded-xl bg-primary-600 text-white font-bold shadow-lg shadow-primary-500/30 transition-all flex items-center justify-center gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i> <?php echo __('ql_new_link'); ?>
                </button>
            </div>
        </div>

        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6 font-bold shadow-sm flex items-center gap-3">
                <i data-lucide="check-circle" class="w-5 h-5"></i> <?php echo __('profile_update_success'); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
            <?php if (empty($links)): ?>
                <div class="md:col-span-2 xl:col-span-3 bg-white dark:bg-zinc-900 rounded-3xl p-12 text-center ring-1 ring-primary-500/30 dark:ring-primary-500/30 shadow-sm border-2 border-dashed border-slate-100 dark:border-slate-800">
                    <div class="w-20 h-20 bg-slate-50 dark:bg-slate-800 rounded-2xl flex items-center justify-center mx-auto mb-6 text-slate-300">
                        <i data-lucide="link-2" class="w-10 h-10"></i>
                    </div>
                    <h3 class="text-xl font-bold text-zinc-900 dark:text-white mb-2"><?php echo __('ql_no_links'); ?></h3>
                    <button onclick="document.getElementById('modalAdd').classList.remove('hidden')" class="mt-4 inline-flex items-center gap-2 px-6 py-3 bg-primary-600 text-white font-bold rounded-xl transition-all">
                        <i data-lucide="plus" class="w-4 h-4"></i> <?php echo __('ql_new_link'); ?>
                    </button>
                </div>
            <?php else: ?>
                <?php foreach ($links as $link): ?>
                    <div class="bg-white dark:bg-zinc-900 p-6 rounded-3xl border border-slate-100 dark:border-slate-800 shadow-sm hover:shadow-xl transition-all duration-300 group">
                        <div class="flex justify-between items-start mb-6">
                            <div class="flex-1 min-w-0 pr-4">
                                <h3 class="text-lg font-black text-zinc-900 dark:text-white truncate mb-1 group-transition-colors"><?php echo htmlspecialchars($link['titulo']); ?></h3>
                                <a href="<?php echo htmlspecialchars($link['url']); ?>" target="_blank" class="text-[10px] md:text-xs text-slate-400 transition-colors flex items-center gap-1">
                                    <i data-lucide="external-link" class="w-3 h-3 shrink-0"></i> 
                                    <span class="truncate"><?php echo htmlspecialchars($link['url']); ?></span>
                                </a>
                            </div>
                            <div class="flex gap-2">
                                <a href="<?php echo htmlspecialchars($link['url']); ?>" target="_blank" class="p-2.5 rounded-xl bg-primary-50 dark:bg-primary-900/20 text-primary-600 hover:text-white transition-all">
                                    <i data-lucide="arrow-up-right" class="w-5 h-5"></i>
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirm('<?php echo __('ql_confirm_delete'); ?>');">
                                    <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                                    <input type="hidden" name="delete" value="<?php echo $link['id']; ?>">
                                    <button type="submit" class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 text-slate-400 hover:bg-rose-500 hover:text-white transition-all">
                                        <i data-lucide="trash-2" class="w-5 h-5"></i>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <?php if (!empty($link['fields'])): ?>
                            <div class="space-y-3 mt-4 pt-4 border-t border-slate-50 dark:border-slate-800/50">
                                <?php foreach ($link['fields'] as $f): ?>
                                    <div class="bg-slate-50 dark:bg-slate-800/50 p-3 rounded-2xl relative group/field overflow-hidden">
                                        <p class="text-[10px] font-black uppercase text-slate-400 tracking-tighter mb-1"><?php echo htmlspecialchars($f['label']); ?></p>
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-bold truncate pr-14 text-zinc-900 dark:text-white <?php echo $f['is_password'] ? 'password-value font-mono tracking-tighter' : ''; ?>" 
                                                  id="field-val-<?php echo $link['id']; ?>-<?php echo $f['id']; ?>"
                                                  data-real-value="<?php echo htmlspecialchars($f['value']); ?>">
                                                <?php echo $f['is_password'] ? '••••••••' : htmlspecialchars($f['value']); ?>
                                            </span>
                                            <div class="absolute right-2 top-1/2 -translate-y-1/2 flex items-center gap-1">
                                                <?php if($f['is_password']): ?>
                                                    <button onclick="toggleVisibility('field-val-<?php echo $link['id']; ?>-<?php echo $f['id']; ?>', this)" class="p-1.5 text-slate-300 hover:text-primary-500 transition-colors">
                                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <button onclick="copyToClipboard(this.closest('.relative').querySelector('span').dataset.realValue, this)" class="p-1.5 text-slate-300 hover:text-primary-500 transition-colors">
                                                    <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Modal Adicionar -->
<div id="modalAdd" class="fixed inset-0 z-[100] hidden overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 transition-opacity bg-zinc-950/80 backdrop-blur-sm" onclick="document.getElementById('modalAdd').classList.add('hidden')"></div>
        <div class="inline-block align-bottom bg-white dark:bg-zinc-900 rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                <div class="p-8">
                    <div class="flex justify-between items-center mb-8">
                        <h3 class="text-2xl font-black text-zinc-900 dark:text-white tracking-tight"><?php echo __('ql_new_link'); ?></h3>
                        <button type="button" onclick="document.getElementById('modalAdd').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 transition-colors"><i data-lucide="x" class="w-6 h-6"></i></button>
                    </div>
                    
                    <div class="space-y-6">
                        <div>
                            <label class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('page_title'); ?></label>
                            <input type="text" name="titulo" required placeholder="Ex: Painel Admin" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 transition-all">
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('list_title'); ?> / Link</label>
                            <input type="url" name="url" required placeholder="https://..." class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-zinc-900 dark:text-white outline-none focus:ring-2 focus:ring-primary-500 transition-all">
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-4">
                                <label class="block text-xs font-black uppercase text-slate-400"><?php echo __('ql_custom_fields'); ?></label>
                                <button type="button" onclick="addField()" class="px-3 py-1 bg-primary-600 text-[10px] font-black uppercase text-white rounded-lg transition-all"><?php echo __('ql_add_field'); ?></button>
                            </div>
                            <div id="extra-fields" class="space-y-4">
                                <!-- JS -->
                            </div>
                        </div>
                    </div>
                </div>
                <div class="px-8 py-6 bg-slate-50 dark:bg-slate-800/50 flex justify-end gap-3 rounded-b-3xl">
                    <button type="button" onclick="document.getElementById('modalAdd').classList.add('hidden')" class="px-6 py-2.5 text-sm font-bold text-slate-500 hover:text-slate-700 transition-all"><?php echo __('btn_cancel'); ?></button>
                    <button type="submit" class="px-8 py-2.5 bg-primary-600 text-white font-black rounded-xl shadow-lg shadow-primary-500/20 transition-all"><?php echo __('btn_save_page'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();

    function addField() {
        const container = document.getElementById('extra-fields');
        const fieldUid = Date.now(); // ID único para o campo
        const wrapper = document.createElement('div');
        wrapper.className = "js-field-card bg-white dark:bg-zinc-900 p-5 rounded-2xl border border-slate-100 dark:border-slate-700 shadow-sm space-y-4 relative group";
        wrapper.innerHTML = `
            <input type="hidden" name="field_ids[]" value="${fieldUid}">
            <div class="space-y-3">
                <div>
                    <label class="text-[9px] font-black uppercase text-slate-400 block mb-1 ml-1 text-zinc-900 dark:text-white"><?php echo __('ql_field_name'); ?></label>
                    <input type="text" name="field_labels[]" required placeholder="<?php echo __('ql_placeholder_name'); ?>" class="w-full px-4 py-2.5 rounded-xl border border-slate-100 dark:border-slate-800 dark:bg-slate-800 text-zinc-900 dark:text-white text-xs outline-none focus:ring-1 focus:ring-primary-500">
                </div>
                <div>
                    <label class="text-[9px] font-black uppercase text-slate-400 block mb-1 ml-1 text-zinc-900 dark:text-white"><?php echo __('ql_field_value'); ?></label>
                    <input type="text" name="field_values[]" required placeholder="<?php echo __('ql_placeholder_value'); ?>" class="w-full px-4 py-2.5 rounded-xl border border-slate-100 dark:border-slate-800 dark:bg-slate-800 text-zinc-900 dark:text-white text-xs outline-none focus:ring-1 focus:ring-primary-500">
                </div>
            </div>
            <div class="flex items-center justify-between pt-3 border-t border-slate-50 dark:border-slate-800">
                <label class="flex items-center gap-2 cursor-pointer group/pass">
                    <input type="checkbox" name="field_passwords[]" value="${fieldUid}" class="rounded border-slate-300 text-primary-600 focus:ring-0 w-4 h-4">
                    <span class="text-[10px] font-bold text-slate-500 group-hover/pass:text-primary-500 transition-colors uppercase"><?php echo __('ql_hide_value'); ?></span>
                </label>
                <button type="button" onclick="this.closest('.js-field-card').remove()" class="p-1.5 text-slate-300 hover:text-rose-500 transition-colors">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                </button>
            </div>
        `;
        container.appendChild(wrapper);
        lucide.createIcons();
    }

    function toggleVisibility(fieldId, btn) {
        const el = document.getElementById(fieldId);
        const realValue = el.dataset.realValue;
        const isMasked = el.textContent.trim() === '••••••••';
        
        if (isMasked) {
            el.textContent = realValue;
            btn.innerHTML = '<i data-lucide="eye-off" class="w-3.5 h-3.5"></i>';
        } else {
            el.textContent = '••••••••';
            btn.innerHTML = '<i data-lucide="eye" class="w-3.5 h-3.5"></i>';
        }
        lucide.createIcons();
    }

    function copyToClipboard(text, btn) {
        const originalIcon = btn.innerHTML;
        
        const doCopy = (txt) => {
            if (navigator.clipboard && window.isSecureContext) {
                return navigator.clipboard.writeText(txt);
            } else {
                const textArea = document.createElement("textarea");
                textArea.value = txt;
                textArea.style.position = "fixed";
                textArea.style.left = "-999999px";
                textArea.style.top = "-999999px";
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();
                return new Promise((res, rej) => {
                    document.execCommand('copy') ? res() : rej();
                    textArea.remove();
                });
            }
        };

        doCopy(text).then(() => {
            btn.innerHTML = '<i data-lucide="check" class="w-3.5 h-3.5 text-emerald-500"></i>';
            lucide.createIcons();
            setTimeout(() => {
                btn.innerHTML = originalIcon;
                lucide.createIcons();
            }, 2000);
        }).catch(() => {
            alert("Erro ao copiar. Tente selecionar o texto manualmente.");
        });
    }
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>

