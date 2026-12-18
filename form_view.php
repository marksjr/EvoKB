<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

global $pdo;

// Opcional: Exigir login para preencher formulários
// verificarLogin(); 

$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
$stmtForm = $pdo->prepare("SELECT f.*, fc.name as category_name FROM forms f LEFT JOIN form_categories fc ON f.category_id = fc.id WHERE f.slug = :slug");
$stmtForm->execute([':slug' => $slug]);
$form = $stmtForm->fetch(PDO::FETCH_ASSOC);

if (!$form) {
    showError("Formulário não encontrado.");
}

$id = $form['id'];

// Verificar se exige login
if ($form['require_login'] && !isset($_SESSION['usuario_id'])) {
    header("Location: " . BASE_URL . "login?msg=" . urlencode("Você precisa estar logado para acessar este formulário."));
    exit;
}

$formIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$ipHash = hash('sha256', $formIp);
$sessionHash = hash('sha256', session_id() ?: $formIp);

// Verificar se limita uma resposta por usuário (server-side + cookie)
if ($form['limit_one']) {
    if (isset($_SESSION['usuario_id'])) {
        $stmtCheck = $pdo->prepare("SELECT id FROM form_submissions WHERE form_id = :form_id AND user_id = :user_id LIMIT 1");
        $stmtCheck->execute([':form_id' => $id, ':user_id' => $_SESSION['usuario_id']]);
        if ($stmtCheck->fetch()) {
            showError("Você já enviou uma resposta para este formulário.");
        }
    } else {
        if (isset($_COOKIE['form_submitted_' . $id])) {
            showError("Você já enviou uma resposta para este formulário. Envie apenas uma vez.");
        }
        // Proteção server-side adicional (cookie removido não burla limite em 24h)
        try {
            $stmtIpCheck = $pdo->prepare("
                SELECT id FROM form_submissions
                WHERE form_id = :fid
                  AND (ip_hash = :iph OR session_hash = :sh)
                  AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
                LIMIT 1
            ");
            $stmtIpCheck->execute([':fid' => $id, ':iph' => $ipHash, ':sh' => $sessionHash]);
            if ($stmtIpCheck->fetch()) {
                showError("Você já enviou uma resposta para este formulário recentemente.");
            }
        } catch (Exception $e) {
            // Coluna ip_hash opcional até aplicar migration 003
        }
    }
}

$structure = json_decode($form['structure_json'], true);
$msg = '';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrfToken($_POST['csrf_token'] ?? '');
    if (
        !checkRateLimit('form_submit_' . $id . '_' . $formIp, 10, 60)
        || !checkRateLimit('form_sess_' . $id . '_' . $sessionHash, 5, 60)
    ) {
        http_response_code(429);
        showError("Muitas tentativas de envio. Aguarde um momento e tente novamente.");
    }
    
    // Proteção Anti-Spam Honeypot
    if (!empty($_POST['website_hp'])) {
        registrarLog('SPAM BLOCKED', "Form ID: $id (Honeypot filled)");
        showError("Requisição inválida.");
    }

    $responses = [];
    $valid = true;
    
    foreach ($structure as $field) {
        $name = slugify($field['label']);
        $type = $field['type'] ?? 'text';
        $required = $field['required'] ?? false;
        $value = '';

        // Tratamento específico por tipo
        if ($type === 'file' || $type === 'multifile') {
            $isMulti = ($type === 'multifile');
            
            // Reestruturar o array de arquivos caso seja múltiplo
            $filesToProcess = [];
            if (isset($_FILES[$name])) {
                $filePost = $_FILES[$name];
                
                // Se for arquivo único ($isMulti == false) O PHP envia como string.
                // Mas, se for multi e a pessoa enviou vários, o PHP envia arrays associativos.
                if (is_array($filePost['name'])) {
                    for ($i = 0; $i < count($filePost['name']); $i++) {
                        if ($filePost['error'][$i] === UPLOAD_ERR_OK) {
                            $filesToProcess[] = [
                                'name' => $filePost['name'][$i],
                                'type' => $filePost['type'][$i],
                                'tmp_name' => $filePost['tmp_name'][$i],
                                'error' => $filePost['error'][$i],
                                'size' => $filePost['size'][$i]
                            ];
                        }
                    }
                } else if ($filePost['error'] === UPLOAD_ERR_OK) {
                    // Arquivo Único (file)
                    $filesToProcess[] = $filePost;
                }
            }

            if (empty($filesToProcess) && $required) {
                $valid = false;
                $erro = "O upload do(s) arquivo(s) '" . $field['label'] . "' é obrigatório.";
            }

            $uploadedPaths = [];
            if ($valid && !empty($filesToProcess)) {
                $maxFilesPerField = 10;
                if (count($filesToProcess) > $maxFilesPerField) {
                    $valid = false;
                    $erro = "Limite máximo de {$maxFilesPerField} arquivos por campo excedido.";
                }

                $allowedStr = getConfig('allowed_extensions', 'jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,zip,txt,mp4,mp3');
                $allowed = array_filter(array_map('trim', explode(',', strtolower((string) $allowedStr))));
                $allowed = array_diff($allowed, ['php', 'phtml', 'svg', 'svgz', 'html', 'htm', 'xhtml', 'js', 'exe', 'sh']);
                $maxSizeMB = (int) getConfig('max_upload_size', 10);
                $maxSizeBytes = $maxSizeMB * 1024 * 1024;
                $dailyQuotaMB = max(10, (int) getConfig('form_daily_upload_quota_mb', 200));
                $dailyQuotaBytes = $dailyQuotaMB * 1024 * 1024;

                // Armazenar uploads de formulários fora do webroot público (download autenticado via /admin/submissions/download)
                $uploadRelativeDir = 'storage/private_uploads/form/';
                $uploadFullDir = ROOT_PATH . str_replace('/', DIRECTORY_SEPARATOR, $uploadRelativeDir);
                if (!is_dir($uploadFullDir)) {
                    mkdir($uploadFullDir, 0750, true);
                }

                // Verificar cota diária por formulário
                $batchBytes = array_sum(array_map(static fn($f) => (int) ($f['size'] ?? 0), $filesToProcess));
                if ($valid) {
                    try {
                        $stmtQuota = $pdo->prepare("SELECT COALESCE(SUM(bytes_size), 0) FROM form_uploads_log WHERE form_id = :fid AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
                        $stmtQuota->execute([':fid' => $id]);
                        $usedToday = (int) $stmtQuota->fetchColumn();
                        if (($usedToday + $batchBytes) > $dailyQuotaBytes) {
                            $valid = false;
                            $erro = "Cota diária de uploads deste formulário foi atingida. Tente novamente mais tarde.";
                        }
                    } catch (Exception $e) {
                        // Tabela form_uploads_log opcional antes da migration 003
                    }
                }

                // Mapa de MIME types permitidos por extensão (sem SVG/HTML)
                $mimeMap = [
                    'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
                    'gif' => ['image/gif'], 'webp' => ['image/webp'],
                    'pdf' => ['application/pdf'],
                    'txt' => ['text/plain'],
                    'doc' => ['application/msword'], 'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
                    'xls' => ['application/vnd.ms-excel'], 'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
                    'zip' => ['application/zip', 'application/x-zip-compressed'],
                    'mp3' => ['audio/mpeg'], 'mp4' => ['video/mp4'], 'mov' => ['video/quicktime'], 'avi' => ['video/x-msvideo'],
                    'webm' => ['video/webm'], 'ogg' => ['audio/ogg', 'video/ogg'],
                ];
                $dangerousMimes = ['application/x-php', 'application/x-httpd-php', 'text/x-php', 'image/svg+xml', 'text/html', 'application/xhtml+xml', 'application/x-executable', 'application/x-sh'];

                if ($valid) foreach ($filesToProcess as $file) {
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

                    if (!in_array($ext, $allowed, true)) {
                        $valid = false;
                        $erro = "Tipo de arquivo (.$ext) não permitido. Permitidos: " . implode(', ', $allowed);
                        break;
                    } elseif ($file['size'] > $maxSizeBytes) {
                        $valid = false;
                        $erro = "O arquivo '" . htmlspecialchars($file['name']) . "' excede o limite de {$maxSizeMB}MB.";
                        break;
                    } else {
                        // Validação MIME type rigorosa
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $detectedMime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
                        if ($finfo) finfo_close($finfo);
                        if (in_array($detectedMime, $dangerousMimes, true) || (isset($mimeMap[$ext]) && !in_array($detectedMime, $mimeMap[$ext], true))) {
                            $valid = false;
                            $erro = "O arquivo '" . htmlspecialchars($file['name']) . "' possui tipo MIME inválido.";
                            break;
                        }
                        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
                        if (move_uploaded_file($file['tmp_name'], $uploadFullDir . $filename)) {
                            $uploadedPaths[] = $uploadRelativeDir . $filename;
                            try {
                                $pdo->prepare("INSERT INTO form_uploads_log (form_id, ip_hash, bytes_size) VALUES (:fid, :iph, :sz)")
                                    ->execute([':fid' => $id, ':iph' => $ipHash, ':sz' => (int) $file['size']]);
                            } catch (Exception $e) {
                            }
                            // Registrar nome original no file manager
                            try {
                                $origName = pathinfo($file['name'], PATHINFO_FILENAME);
                                $stmtReg = $pdo->prepare("INSERT INTO uploads_info (filename, nome_original) VALUES (:file, :orig) ON DUPLICATE KEY UPDATE nome_original = :orig2");
                                $stmtReg->execute([':file' => $filename, ':orig' => $origName, ':orig2' => $origName]);
                            } catch (Exception $e) {
                            }
                        } else {
                            $valid = false;
                            $erro = "Falha ao fazer upload do arquivo '" . htmlspecialchars($file['name']) . "'.";
                            break;
                        }
                    }
                }
            }
            
            if ($valid) {
                $value = implode(', ', $uploadedPaths);
            }
        } elseif ($type === 'checkboxes') {
            // Múltiplos checkboxes retornam array
            $val = $_POST[$name] ?? [];
            if ($required && empty($val)) {
                $valid = false;
                $erro = "Selecione pelo menos uma opção em '" . htmlspecialchars($field['label']) . "'.";
            }
            $value = is_array($val) ? implode(', ', $val) : $val;
        } elseif ($type === 'checkbox') {
            // Checkbox único de confirmação — armazena texto legível
            $raw = $_POST[$name] ?? '';
            if ($required && empty($raw)) {
                $valid = false;
                $erro = "O campo '" . $field['label'] . "' é obrigatório.";
            }
            $value = !empty($raw) ? __('view_feedback_yes') : __('view_feedback_no');
        } else {
            // Campos normais (text, select, radio, date, time, textarea)
            $value = $_POST[$name] ?? '';
            if ($required && empty($value)) {
                $valid = false;
                $erro = "O campo '" . $field['label'] . "' é obrigatório.";
            }
        }
        
        if (!$valid) break;
        $responses[$field['label']] = $value;
    }
    
    if ($valid) {
        try {
            $user_id = $_SESSION['usuario_id'] ?? null;
            $data_json = json_encode($responses, JSON_UNESCAPED_UNICODE);
            
            try {
                $stmtSub = $pdo->prepare("INSERT INTO form_submissions (form_id, user_id, ip_hash, session_hash, data_json, status) VALUES (:form_id, :user_id, :iph, :sh, :data_json, 'Pendente')");
                $stmtSub->execute([
                    ':form_id' => $id,
                    ':user_id' => $user_id,
                    ':iph' => $ipHash,
                    ':sh' => $sessionHash,
                    ':data_json' => $data_json
                ]);
            } catch (Exception $e) {
                // Fallback para schema anterior à migration 003
                $stmtSub = $pdo->prepare("INSERT INTO form_submissions (form_id, user_id, data_json, status) VALUES (:form_id, :user_id, :data_json, 'Pendente')");
                $stmtSub->execute([
                    ':form_id' => $id,
                    ':user_id' => $user_id,
                    ':data_json' => $data_json
                ]);
            }
            $submissionId = $pdo->lastInsertId();

            // --- Enfileirar Notificação por E-mail (assíncrono — P2-05) ---
            if (!empty($form['notification_emails'])) {
                $recipients = array_map('trim', explode(',', $form['notification_emails']));
                $siteName = getConfig('site_name', 'Evo KB');
                $baseUrl = getBaseUrl();
                $subject = __('email_form_subject', ['form_name' => $form['title']]);

                // Montar corpo do e-mail (apenas notificação, sem respostas completas)
                $body = "<p><strong>" . __('email_form_name') . ":</strong> " . htmlspecialchars($form['title']) . "</p>";
                $body .= "<p><strong>" . __('email_form_date') . ":</strong> " . date('d/m/Y H:i') . "</p>";

                if ($user_id) {
                    $stmtUser = $pdo->prepare("SELECT nome, nome_completo, email, external_id FROM usuarios WHERE id = :id");
                    $stmtUser->execute([':id' => $user_id]);
                    $userData = $stmtUser->fetch(PDO::FETCH_ASSOC);
                    $body .= "<p><strong>" . __('email_form_user') . ":</strong> " . htmlspecialchars($userData['nome_completo'] ?: $userData['nome']) . " (@" . htmlspecialchars($userData['nome']) . ")</p>";
                    if ($userData['external_id']) $body .= "<p><strong>" . __('email_form_external_id') . ":</strong> " . htmlspecialchars($userData['external_id']) . "</p>";
                } else {
                    $body .= "<p><strong>" . __('email_form_user') . ":</strong> " . __('email_form_anonymous') . "</p>";
                }

                $adminUrl = $baseUrl . "admin/submissions/view?id=" . $submissionId;
                $emailHtml = emailTemplate(__('email_form_title'), $body, __('email_form_view_admin'), $adminUrl);

                foreach ($recipients as $to) {
                    if (filter_var($to, FILTER_VALIDATE_EMAIL)) {
                        \App\Services\EmailQueueService::enqueueOrSend($pdo, $to, $subject, $emailHtml);
                    }
                }
            }

            // Gravar Cookie para limitar resposta (visitantes)
            if ($form['limit_one'] && !isset($_SESSION['usuario_id'])) {
                $cookieSecure = function_exists('evokb_is_https_request') ? evokb_is_https_request() : false;
                setcookie('form_submitted_' . $id, '1', [
                    'expires' => time() + (86400 * 365),
                    'path' => '/',
                    'secure' => $cookieSecure,
                    'httponly' => true,
                    'samesite' => 'Lax'
                ]);
            }

            $msg = "Formulário enviado com sucesso!";
        } catch (Exception $e) {
            error_log("Erro ao processar envio de formulário: " . $e->getMessage());
            $erro = "Erro ao processar envio. Tente novamente.";
        }
    }
}

$siteName = getConfig('site_name', 'Evo KB');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($form['title']); ?> - <?php echo htmlspecialchars($siteName); ?></title>
    
    <?php $primaryColor = getConfig('primary_color', '#2563eb'); ?>
    <!-- Tailwind CSS -->
    <link href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/css/app.css" rel="stylesheet">
    <script>
        const primaryHex = '<?php echo htmlspecialchars($primaryColor, ENT_QUOTES, 'UTF-8'); ?>';
        function adjustColor(hex, percent) {
            const num = parseInt(hex.replace("#", ""), 16);
            const amt = Math.round(2.55 * percent);
            const R = (num >> 16) + amt;
            const G = (num >> 8 & 0x00FF) + amt;
            const B = (num & 0x0000FF) + amt;
            return "#" + (0x1000000 + (R < 255 ? R < 0 ? 0 : R : 255) * 0x10000 + (G < 255 ? G < 0 ? 0 : G : 255) * 0x100 + (B < 255 ? B < 0 ? 0 : B : 255)).toString(16).slice(1);
        }
        window.tailwind = window.tailwind || {}; window.tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: adjustColor(primaryHex, 90),
                            100: adjustColor(primaryHex, 80),
                            200: adjustColor(primaryHex, 60),
                            300: adjustColor(primaryHex, 40),
                            400: adjustColor(primaryHex, 20),
                            500: primaryHex, 
                            600: primaryHex,
                            700: adjustColor(primaryHex, -15),
                            800: adjustColor(primaryHex, -30),
                            900: adjustColor(primaryHex, -45),
                            950: adjustColor(primaryHex, -60)
                        },
                        dark: {
                            bg: '#09090b', /* Zinc 950 */
                            card: '#121214', /* Zinc 900 */
                            border: '#27272a' /* Zinc 800 */
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <script>
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark')
        } else {
            document.documentElement.classList.remove('dark')
        }
    </script>

    <link href="assets/style.css" rel="stylesheet">
    <script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/lucide/lucide.min.js"></script>
    <script src="https://unpkg.com/imask"></script>
</head>
<body class="bg-slate-50 dark:bg-zinc-950 text-zinc-900 dark:text-slate-100 transition-colors duration-300 min-h-screen flex flex-col">
    <?php include 'includes/navbar.php'; ?>

    <main class="flex-grow max-w-[95%] mx-auto px-4 sm:px-6 lg:px-8 py-12 w-full">
        <div class="mb-12 text-center">
            <h1 class="text-4xl font-black tracking-tight mb-4 text-zinc-900 dark:text-white"><?php echo htmlspecialchars($form['title']); ?></h1>
            <?php if ($form['description']): ?>
                <p class="text-slate-500 dark:text-slate-400 max-w-2xl mx-auto"><?php echo nl2br(htmlspecialchars($form['description'])); ?></p>
            <?php endif; ?>
        </div>

        <?php if ($msg): ?>
            <div class="max-w-3xl mx-auto bg-emerald-50 text-emerald-600 p-8 rounded-3xl border border-emerald-100 text-center shadow-xl shadow-emerald-500/10">
                <div class="w-16 h-16 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i data-lucide="check" class="w-8 h-8 text-emerald-600"></i>
                </div>
                <h2 class="text-2xl font-black mb-2">Sucesso!</h2>
                <p class="mb-8 font-medium"><?php echo htmlspecialchars($msg); ?></p>
                <a href="<?php echo BASE_URL; ?>form/<?php echo htmlspecialchars($slug); ?>" class="inline-flex items-center px-8 py-3 bg-primary-600 text-white rounded-xl text-sm font-black shadow-lg transition-all">
                    Enviar outra resposta
                </a>
            </div>
        <?php else: ?>
            <div class="bg-white dark:bg-zinc-900 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 p-8 sm:p-12">
                <?php if ($erro): ?>
                    <div class="bg-rose-50 text-rose-600 p-4 rounded-xl mb-8 border border-rose-100 text-sm font-bold flex items-center">
                        <i data-lucide="alert-circle" class="w-4 h-4 mr-2"></i>
                        <?php echo htmlspecialchars($erro); ?>
                    </div>
                <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" class="space-y-8">
                        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                        
                        <!-- Honeypot field (invisível para humanos) -->
                        <div style="display:none;">
                            <input type="text" name="website_hp" autocomplete="off">
                        </div>
                        
                        <?php foreach ($structure as $field): 
                            $fieldName = slugify($field['label']);
                            $type = $field['type'] ?? 'text';
                            $required = $field['required'] ?? false;
                            $mask = $field['mask'] ?? '';
                        ?>
                            <div class="space-y-2">
                                <label class="block text-[10px] font-black uppercase text-slate-400 tracking-widest px-1">
                                    <?php echo htmlspecialchars($field['label']); ?>
                                    <?php if ($required): ?><span class="text-rose-500">*</span><?php endif; ?>
                                </label>

                                <?php if ($type === 'textarea'): ?>
                                    <textarea name="<?php echo htmlspecialchars($fieldName); ?>" <?php echo $required ? 'required' : ''; ?> rows="4" class="w-full px-5 py-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 outline-none focus:ring-2 focus:ring-primary-500 transition-all"></textarea>
                                
                                <?php elseif ($type === 'select'): ?>
                                    <select name="<?php echo htmlspecialchars($fieldName); ?>" <?php echo $required ? 'required' : ''; ?> class="w-full px-5 py-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 outline-none focus:ring-2 focus:ring-primary-500 transition-all">
                                        <option value="">Selecione...</option>
                                        <?php foreach ($field['options'] as $opt): ?>
                                            <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                                        <?php endforeach; ?>
                                    </select>

                                <?php elseif ($type === 'radio'): ?>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 mt-2">
                                        <?php foreach ($field['options'] as $opt): ?>
                                        <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-100 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/50 cursor-pointer transition-colors">
                                            <input type="radio" name="<?php echo $fieldName; ?>" value="<?php echo htmlspecialchars($opt); ?>" <?php echo $required ? 'required' : ''; ?> class="w-5 h-5 border-slate-200 text-primary-600 focus:ring-primary-500">
                                            <span class="text-sm font-medium text-slate-700 dark:text-slate-300"><?php echo htmlspecialchars($opt); ?></span>
                                        </label>
                                        <?php endforeach; ?>
                                    </div>

                                <?php elseif ($type === 'checkboxes'): ?>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 mt-2">
                                        <?php foreach ($field['options'] as $opt): ?>
                                        <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-100 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/50 cursor-pointer transition-colors">
                                            <input type="checkbox" name="<?php echo $fieldName; ?>[]" value="<?php echo htmlspecialchars($opt); ?>" class="w-5 h-5 rounded border-slate-200 text-primary-600 focus:ring-primary-500">
                                            <span class="text-sm font-medium text-slate-700 dark:text-slate-300"><?php echo htmlspecialchars($opt); ?></span>
                                        </label>
                                        <?php endforeach; ?>
                                    </div>

                                <?php elseif ($type === 'file'): ?>
                                    <div class="mt-2">
                                        <label class="flex flex-col items-center justify-center w-full h-32 border-2 border-slate-300 border-dashed rounded-2xl cursor-pointer bg-slate-50 dark:bg-slate-800/30 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                                            <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                                <i data-lucide="upload-cloud" class="w-8 h-8 mb-2 text-slate-400"></i>
                                                <p class="text-sm text-slate-500 dark:text-slate-400"><span class="font-bold">Clique para enviar</span> ou arraste</p>
                                                <p class="text-xs text-slate-400">PDF, IMG, DOC (MAX. 10MB)</p>
                                            </div>
                                            <input type="file" name="<?php echo $fieldName; ?>" class="hidden" <?php echo $required ? 'required' : ''; ?>>
                                        </label>
                                    </div>

                                <?php elseif ($type === 'multifile'): ?>
                                    <div class="mt-2">
                                        <label class="flex flex-col items-center justify-center w-full min-h-[8rem] border-2 border-slate-300 border-dashed rounded-2xl cursor-pointer bg-slate-50 dark:bg-slate-800/30 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                                            <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                                <i data-lucide="copy" class="w-8 h-8 mb-2 text-slate-400"></i>
                                                <p class="text-sm text-slate-500 dark:text-slate-400"><span class="font-bold">Clique para enviar vários arquivos</span> ou arraste</p>
                                                <p class="text-xs text-slate-400">PDF, IMG, DOC (MAX. 10MB por arquivo)</p>
                                            </div>
                                            <input type="file" name="<?php echo $fieldName; ?>[]" class="hidden" multiple <?php echo $required ? 'required' : ''; ?>>
                                        </label>
                                        <ul class="mt-2 space-y-1 text-sm text-primary-600 font-bold empty:hidden selected-files-list"></ul>
                                    </div>

                                <?php elseif ($type === 'checkbox'): // Checkbox único de confirmação ?>
                                    <label class="flex items-center gap-3 p-1 cursor-pointer group">
                                        <input type="checkbox" name="<?php echo htmlspecialchars($fieldName); ?>" value="1" <?php echo $required ? 'required' : ''; ?> class="w-5 h-5 rounded border-slate-200 text-primary-600 focus:ring-primary-500">
                                        <span class="text-sm font-medium text-slate-600 dark:text-slate-300 group-transition-colors">Marque se concorda</span>
                                    </label>

                                <?php elseif ($type === 'datetime' || $type === 'datetime-local'): ?>
                                    <input type="datetime-local" name="<?php echo htmlspecialchars($fieldName); ?>" <?php echo $required ? 'required' : ''; ?> class="w-full px-5 py-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 outline-none focus:ring-2 focus:ring-primary-500 transition-all">

                                <?php else: // text, email, date, time ?>
                                    <input type="<?php echo htmlspecialchars($type); ?>" name="<?php echo htmlspecialchars($fieldName); ?>" <?php if($mask) echo 'data-mask="' . htmlspecialchars($mask) . '"'; ?> <?php echo $required ? 'required' : ''; ?> class="w-full px-5 py-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 outline-none focus:ring-2 focus:ring-primary-500 transition-all">
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>

                        <div class="pt-6">
                            <button type="submit" class="w-full px-8 py-5 bg-primary-600 text-white font-black rounded-2xl shadow-xl shadow-primary-500/20 transition-all text-lg">
                                Enviar Formulário
                            </button>
                        </div>
                    </form>
                </div>
        <?php endif; ?>
    </main>

    <?php include 'includes/footer.php'; ?>
    <script>
        lucide.createIcons();
        
        // Visual feedback for file inputs (single & multi)
        document.querySelectorAll('input[type="file"]').forEach(input => {
            input.addEventListener('change', e => {
                const label = e.target.closest('label');
                const isMulti = input.hasAttribute('multiple');
                
                if (!isMulti) {
                    const fileName = e.target.files[0]?.name;
                    if(fileName) {
                        label.querySelector('p.text-sm').innerHTML = `<span class="font-bold text-primary-600">${fileName}</span>`;
                    }
                } else {
                    const files = Array.from(e.target.files);
                    const listContainer = label.nextElementSibling; // The ul.selected-files-list
                    if(listContainer && listContainer.classList.contains('selected-files-list')) {
                        listContainer.innerHTML = '';
                        if(files.length > 0) {
                            label.querySelector('p.text-sm').innerHTML = `<span class="font-bold text-primary-600">${files.length} arquivo(s) selecionado(s)</span>`;
                            files.forEach(f => {
                                listContainer.innerHTML += `<li><i data-lucide="file" class="w-3 h-3 inline mr-1"></i> ${f.name} (${(f.size/1024/1024).toFixed(2)}MB)</li>`;
                            });
                            lucide.createIcons();
                        } else {
                            label.querySelector('p.text-sm').innerHTML = `<span class="font-bold">Clique para enviar vários arquivos</span> ou arraste`;
                        }
                    }
                }
            });
        });

        // Initialize Universal Masks
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('input[data-mask]').forEach(input => {
                const maskPattern = input.dataset.mask;
                if (maskPattern) {
                    IMask(input, {
                        mask: maskPattern
                    });
                }
            });
        });
    </script>
</body>
</html>

