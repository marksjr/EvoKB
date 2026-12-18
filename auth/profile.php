<?php
require_once '../includes/auth.php';
verificarLogin();

require_once '../config/db.php';
require_once '../includes/functions.php';

ensureUserAvatarColumn();
ensureTranslationKeysInDatabase([
    'profile_photo' => ['pt' => 'Foto de Perfil', 'en' => 'Profile Photo'],
    'profile_photo_hint' => ['pt' => 'Envie uma imagem JPG, PNG, GIF ou WEBP para personalizar seu perfil.', 'en' => 'Upload a JPG, PNG, GIF, or WEBP image to personalize your profile.'],
    'profile_photo_remove' => ['pt' => 'Remover foto atual', 'en' => 'Remove current photo'],
    'profile_photo_invalid' => ['pt' => 'Envie uma imagem válida em JPG, PNG, GIF ou WEBP.', 'en' => 'Upload a valid JPG, PNG, GIF, or WEBP image.'],
    'profile_photo_upload_error' => ['pt' => 'Não foi possível salvar a foto de perfil.', 'en' => 'Could not save the profile photo.'],
    'profile_photo_too_large' => ['pt' => 'A foto de perfil excede o tamanho máximo permitido de :max.', 'en' => 'The profile photo exceeds the maximum allowed size of :max.'],
    'profile_photo_change' => ['pt' => 'Alterar foto', 'en' => 'Change photo'],
    'profile_photo_crop_title' => ['pt' => 'Ajustar Foto de Perfil', 'en' => 'Adjust Profile Photo'],
    'profile_photo_crop_hint' => ['pt' => 'Arraste para reposicionar. Use os controles para ajustar.', 'en' => 'Drag to reposition. Use controls to adjust.'],
    'profile_photo_crop_confirm' => ['pt' => 'Aplicar', 'en' => 'Apply'],
    'profile_photo_crop_cancel' => ['pt' => 'Cancelar', 'en' => 'Cancel'],
    'profile_photo_crop_zoom_in' => ['pt' => 'Mais zoom', 'en' => 'Zoom in'],
    'profile_photo_crop_zoom_out' => ['pt' => 'Menos zoom', 'en' => 'Zoom out'],
    'profile_photo_crop_rotate_left' => ['pt' => 'Girar esquerda', 'en' => 'Rotate left'],
    'profile_photo_crop_rotate_right' => ['pt' => 'Girar direita', 'en' => 'Rotate right'],
    'profile_photo_crop_flip_h' => ['pt' => 'Espelhar horizontal', 'en' => 'Flip horizontal'],
    'profile_photo_crop_flip_v' => ['pt' => 'Espelhar vertical', 'en' => 'Flip vertical'],
    'profile_photo_crop_reset' => ['pt' => 'Resetar', 'en' => 'Reset'],
]);

$id = $_SESSION['usuario_id'];
$msg = '';
$error = '';

$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = :id");
$stmt->execute([':id' => $id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$allowChangeFullName = getConfig('allow_change_full_name', '1') === '1';

require __DIR__ . '/partials/profile_post_handler.php';

$siteName = getConfig('site_name', 'Evo KB');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <?php $favicon = getConfig('favicon_url'); if ($favicon): ?><link rel="shortcut icon" href="<?php echo htmlspecialchars($favicon); ?>" type="image/x-icon"><?php endif; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('profile_title'); ?> - <?php echo htmlspecialchars($siteName); ?></title>
    <link href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/css/app.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>assets/style.css" rel="stylesheet">
    <link href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/cropperjs/cropper.min.css" rel="stylesheet">
    <script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/lucide/lucide.min.js"></script>
    <style>
        .cropper-view-box,
        .cropper-face { border-radius: 50%; }
        .cropper-view-box { outline: 2px solid rgba(var(--color-primary-500, 99 102 241), 0.75); outline-color: #6366f1; }
        .cropper-dashed { display: none; }
        .cropper-point { background-color: #6366f1; }
    </style>
</head>
<body class="bg-slate-50 dark:bg-zinc-950 text-zinc-900 dark:text-slate-100 transition-colors duration-300">

<?php include '../includes/navbar.php'; ?>

<main class="w-full px-4 sm:px-6 lg:px-8 py-8 md:py-12">

    <div class="mb-10">
        <h1 class="text-3xl font-black tracking-tight"><?php echo __('profile_title'); ?></h1>
        <p class="text-slate-500"><?php echo __('profile_subtitle'); ?></p>
    </div>

    <?php if ($msg): ?>
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-100 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 flex items-center shadow-sm">
            <i data-lucide="check-circle" class="w-5 h-5 mr-3"></i>
            <span class="text-sm font-bold"><?php echo htmlspecialchars($msg); ?></span>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="mb-6 p-4 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-100 dark:border-rose-800 text-rose-700 dark:text-rose-300 flex items-center shadow-sm">
            <i data-lucide="alert-circle" class="w-5 h-5 mr-3"></i>
            <span class="text-sm font-bold"><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">

        <!-- Info Corporativa -->
        <div class="md:col-span-1 space-y-6">
            <div class="bg-white dark:bg-zinc-900 p-6 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30">
                <div class="flex flex-col items-center text-center">
                    <?php if (!empty($user['avatar'])): ?>
                        <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="<?php echo htmlspecialchars($user['nome']); ?>" class="w-20 h-20 rounded-full object-cover shadow-xl mb-4 ring-4 ring-white dark:ring-zinc-800">
                    <?php else: ?>
                        <div class="w-20 h-20 rounded-full bg-gradient-to-br from-primary-500 to-primary-600 flex items-center justify-center text-white text-3xl font-black shadow-xl mb-4">
                            <?php echo strtoupper(substr($user['nome'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    <h2 class="font-bold text-lg"><?php echo htmlspecialchars($user['nome']); ?></h2>
                    <p class="text-xs text-slate-400 uppercase font-black tracking-widest mt-1"><?php echo __('level_' . $user['nivel']); ?></p>
                </div>

                <div class="mt-8 pt-6 border-t border-slate-100 dark:border-slate-800 space-y-4">
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-tighter"><?php echo __('profile_id_externo'); ?></p>
                        <p class="text-sm font-bold text-primary-600"><?php echo htmlspecialchars($user['external_id'] ?: __('profile_no_id_externo')); ?></p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-tighter"><?php echo __('login_email_user'); ?></p>
                        <p class="text-sm font-medium"><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-primary-600 p-6 rounded-3xl shadow-xl text-white">
                <h3 class="font-bold mb-2 flex items-center gap-2">
                    <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
                    <?php echo __('profile_reports'); ?>
                </h3>
                <p class="text-xs text-white leading-relaxed">
                    <?php echo __('profile_reports_desc', ['mat' => '<strong>' . htmlspecialchars($user['external_id'] ?: '---') . '</strong>']); ?>
                </p>
            </div>
        </div>

        <!-- Conteúdo Principal com Abas -->
        <div class="md:col-span-2">
            <div class="flex border-b border-slate-200 dark:border-slate-800 mb-6">
                <button onclick="switchTab('tab-dados')" id="btn-tab-dados" class="px-6 py-3 text-sm font-bold text-primary-600 border-b-2 border-primary-600 transition-colors focus:outline-none">
                    <?php echo __('profile_tab_data'); ?>
                </button>
                <button onclick="switchTab('tab-resultados')" id="btn-tab-resultados" class="px-6 py-3 text-sm font-bold text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 border-b-2 border-transparent transition-colors focus:outline-none flex items-center gap-2">
                    <?php echo __('profile_tab_results'); ?>
                    <?php
                    if (!empty($user['external_id'])) {
                        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM external_data WHERE external_id = :eid AND updated_at >= NOW() - INTERVAL 24 HOUR");
                        $stmtCount->execute([':eid' => $user['external_id']]);
                        $countResults = (int) $stmtCount->fetchColumn();
                        if ($countResults > 0) {
                            echo '<span class="bg-primary-600 text-white text-[9px] px-1.5 py-0.5 rounded-full">' . $countResults . '</span>';
                        }
                    }
                    ?>
                </button>
            </div>

            <!-- Aba: Meus Dados -->
            <div id="tab-dados" class="tab-content">
                <div class="bg-white dark:bg-zinc-900 p-8 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30">
                    <form method="POST" enctype="multipart/form-data" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                        <h3 class="text-lg font-bold border-b border-slate-50 dark:border-slate-800 pb-4 mb-6"><?php echo __('profile_personal_info'); ?></h3>

                        <div>
                            <label class="block text-xs font-black uppercase text-slate-400 mb-3"><?php echo __('profile_photo'); ?></label>
                            <input type="hidden" name="cropped_avatar" id="cropped_avatar" value="">
                            <div class="flex flex-col md:flex-row gap-4 md:items-center">
                                <div class="relative group">
                                    <?php if (!empty($user['avatar'])): ?>
                                        <img id="avatar-preview" src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="<?php echo htmlspecialchars($user['nome']); ?>" class="w-24 h-24 rounded-2xl object-cover shadow-md ring-1 ring-slate-200 dark:ring-slate-700">
                                    <?php else: ?>
                                        <div id="avatar-placeholder" class="w-24 h-24 rounded-2xl bg-gradient-to-br from-primary-500 to-primary-600 flex items-center justify-center text-white text-3xl font-black shadow-md">
                                            <?php echo strtoupper(substr($user['nome'], 0, 1)); ?>
                                        </div>
                                        <img id="avatar-preview" src="" alt="" class="w-24 h-24 rounded-2xl object-cover shadow-md ring-1 ring-slate-200 dark:ring-slate-700 hidden">
                                    <?php endif; ?>
                                    <label for="avatar-input" class="absolute inset-0 flex items-center justify-center bg-black/50 rounded-2xl opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer">
                                        <i data-lucide="camera" class="w-6 h-6 text-white"></i>
                                    </label>
                                </div>

                                <div class="flex-1 space-y-3">
                                    <input type="file" id="avatar-input" name="avatar" accept=".jpg,.jpeg,.png,.gif,.webp,image/jpeg,image/png,image/gif,image/webp" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 transition-all file:mr-4 file:border-0 file:bg-primary-600 file:px-4 file:py-2 file:text-white file:rounded-lg file:font-bold">
                                    <p class="text-xs text-slate-500"><?php echo __('profile_photo_hint'); ?></p>
                                    <?php if (!empty($user['avatar'])): ?>
                                        <label class="inline-flex items-center gap-2 text-xs font-bold text-rose-500">
                                            <input type="checkbox" name="remove_avatar" value="1" class="rounded border-slate-300 text-rose-500 focus:ring-rose-500">
                                            <span><?php echo __('profile_photo_remove'); ?></span>
                                        </label>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php require __DIR__ . '/partials/profile_avatar_cropper.php'; ?>
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('profile_display_name'); ?></label>
                            <input type="text" value="<?php echo htmlspecialchars($user['nome']); ?>" disabled class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-800 border-transparent text-slate-500 cursor-not-allowed">
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('profile_full_name'); ?></label>
                            <input type="text" name="nome_completo" value="<?php echo htmlspecialchars($user['nome_completo'] ?? ''); ?>"
                                   <?php echo !$allowChangeFullName ? 'disabled' : ''; ?>
                                   class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 transition-all <?php echo !$allowChangeFullName ? 'text-slate-500 cursor-not-allowed opacity-70' : ''; ?>">
                            <?php if (!$allowChangeFullName): ?>
                                <p class="mt-1 text-[9px] text-slate-400 italic"><?php echo __('profile_readonly_hint'); ?></p>
                            <?php endif; ?>
                        </div>

                        <h3 class="text-lg font-bold border-b border-slate-50 dark:border-slate-800 pb-4 mt-10 mb-6 text-rose-500"><?php echo __('profile_change_password'); ?></h3>

                        <?php if (!empty($user['google_id'])): ?>
                            <div class="mb-4 bg-blue-50 dark:bg-blue-900/20 border-l-4 border-blue-500 p-3">
                                <p class="text-xs text-blue-700 dark:text-blue-400"><?php echo __('profile_google_set_password'); ?></p>
                            </div>
                        <?php endif; ?>

                        <div class="space-y-4">
                            <?php if (empty($user['google_id'])): ?>
                            <div>
                                <label class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('profile_current_password'); ?></label>
                                <div class="relative">
                                    <input type="password" id="senha_atual" name="senha_atual" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 transition-all pr-10">
                                    <button type="button" onclick="togglePassword('senha_atual', this)" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 transition-colors">
                                        <span class="icon-container"><i data-lucide="eye" class="w-5 h-5"></i></span>
                                    </button>
                                </div>
                            </div>
                            <?php endif; ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('profile_new_password'); ?></label>
                                    <div class="relative">
                                        <input type="password" id="nova_senha" name="nova_senha" oninput="checkPasswordStrength(this.value)" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 transition-all pr-10">
                                        <button type="button" onclick="togglePassword('nova_senha', this)" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 transition-colors">
                                            <span class="icon-container"><i data-lucide="eye" class="w-5 h-5"></i></span>
                                        </button>
                                    </div>
                                    <div id="password-strength-container" class="hidden mt-2 space-y-1">
                                        <p class="text-[10px] font-black uppercase tracking-widest text-zinc-900 dark:text-slate-400">
                                            <?php echo __('password_strength'); ?>: <span id="strength-text"></span>
                                        </p>
                                        <p id="password-guide" class="text-[9px] text-slate-400 leading-tight">
                                            <?php echo __('password_req_guide'); ?>
                                        </p>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-black uppercase text-slate-400 mb-2"><?php echo __('profile_confirm_password'); ?></label>
                                    <div class="relative">
                                        <input type="password" id="confirma_senha" name="confirma_senha" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 transition-all pr-10">
                                        <button type="button" onclick="togglePassword('confirma_senha', this)" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 transition-colors">
                                            <span class="icon-container"><i data-lucide="eye" class="w-5 h-5"></i></span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="w-full py-4 bg-primary-600 text-white font-bold rounded-2xl shadow-lg shadow-primary-500/30 transition-all mt-6">
                            <?php echo __('profile_save_btn'); ?>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Aba: Meus Resultados -->
            <div id="tab-resultados" class="tab-content hidden">
                <?php
                if (!empty($user['external_id'])) {
                    $stmtExt = $pdo->prepare("SELECT data_key, data_value, updated_at FROM external_data WHERE external_id = :eid AND updated_at >= NOW() - INTERVAL 24 HOUR ORDER BY updated_at DESC");
                    $stmtExt->execute([':eid' => $user['external_id']]);
                    $externalData = $stmtExt->fetchAll(PDO::FETCH_ASSOC);

                    if ($externalData):
                ?>
                <div class="bg-white dark:bg-zinc-900 p-8 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-lg font-bold flex items-center gap-2 text-slate-700 dark:text-slate-200">
                            <i data-lucide="activity" class="w-5 h-5 text-primary-600"></i>
                            <?php echo __('profile_results_title'); ?>
                        </h3>
                        <span class="text-[10px] text-slate-400 bg-slate-100 dark:bg-slate-800 px-2 py-1 rounded-lg"><?php echo __('profile_results_badge_24h'); ?></span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        <?php foreach ($externalData as $data):
                            $val = $data['data_value'];
                            $rawKey = $data['data_key'];
                            $isPercent = false;
                            $percentVal = 0;
                            $isMoney = false;
                            $isVariation = false;
                            $variationPositive = false;

                            $label = mb_convert_case(str_replace('_', ' ', $rawKey), MB_CASE_TITLE, 'UTF-8');

                            if (strpos($val, '%') !== false) {
                                $clean = str_replace(',', '.', (string) preg_replace('/[^0-9,.\-]/', '', $val));
                                $percentVal = max(0, min(100, (float) $clean));
                                $isPercent = true;
                            } elseif (stripos($val, 'R$') !== false || strpos($val, '$') !== false) {
                                $isMoney = true;
                            }

                            if (stripos($rawKey, 'variacao') !== false || stripos($rawKey, 'variação') !== false) {
                                $isVariation = true;
                                $variationPositive = strpos($val, '+') !== false || ((float) preg_replace('/[^0-9,.\-]/', '', str_replace(',', '.', $val)) > 0);
                            }

                            $barColor = 'bg-primary-600';
                            if ($isPercent) {
                                $barColor = $percentVal >= 80 ? 'bg-emerald-500' : ($percentVal >= 50 ? 'bg-amber-500' : 'bg-rose-500');
                            }

                            $icon = $isVariation ? ($variationPositive ? 'trending-up' : 'trending-down') : ($isPercent ? 'pie-chart' : ($isMoney ? 'dollar-sign' : 'bar-chart-2'));
                            $iconColor = $isVariation ? ($variationPositive ? 'text-emerald-500' : 'text-rose-500') : 'text-slate-300';
                        ?>
                        <div class="flex flex-col justify-between p-5 bg-slate-50 dark:bg-slate-800/50 rounded-2xl border border-slate-100 dark:border-slate-800 hover:border-primary-500/30 transition-all group">
                            <div class="flex justify-between items-start mb-2">
                                <p class="text-[10px] font-black uppercase text-slate-400 tracking-wider"><?php echo htmlspecialchars($label); ?></p>
                                <i data-lucide="<?php echo $icon; ?>" class="w-4 h-4 <?php echo $iconColor; ?>"></i>
                            </div>
                            <div>
                                <p class="text-xl font-black <?php echo $isVariation ? ($variationPositive ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400') : 'text-slate-800 dark:text-slate-100'; ?>"><?php echo htmlspecialchars($data['data_value']); ?></p>
                                <?php if ($isPercent): ?>
                                    <div class="w-full bg-slate-200 dark:bg-slate-700 rounded-full h-1.5 mt-3 overflow-hidden">
                                        <div class="<?php echo $barColor; ?> h-1.5 rounded-full transition-all duration-1000 ease-out" style="width: <?php echo $percentVal; ?>%"></div>
                                    </div>
                                <?php endif; ?>
                                <p class="text-[9px] text-slate-400 mt-2 flex items-center gap-1">
                                    <i data-lucide="clock" class="w-3 h-3"></i>
                                    <?php echo __('profile_results_updated'); ?> <?php echo date('d/m H:i', strtotime($data['updated_at'])); ?>
                                </p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else: ?>
                    <div class="bg-white dark:bg-zinc-900 p-12 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 text-center">
                        <div class="w-16 h-16 bg-slate-50 dark:bg-slate-800 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-300">
                            <i data-lucide="inbox" class="w-8 h-8"></i>
                        </div>
                        <h3 class="font-bold text-slate-700 dark:text-slate-200 mb-2"><?php echo __('profile_results_empty_title'); ?></h3>
                        <p class="text-sm text-slate-500 max-w-xs mx-auto"><?php echo __('profile_results_empty_desc'); ?></p>
                    </div>
                <?php endif;
                } else { ?>
                    <div class="bg-amber-50 dark:bg-amber-900/10 p-8 rounded-3xl border border-amber-100 dark:border-amber-800/30 text-center">
                        <i data-lucide="alert-triangle" class="w-10 h-10 text-amber-500 mx-auto mb-4"></i>
                        <h3 class="font-bold text-amber-800 dark:text-amber-200 mb-2"><?php echo __('profile_no_id_externo_title'); ?></h3>
                        <p class="text-sm text-amber-700 dark:text-amber-300"><?php echo __('profile_no_id_externo_desc'); ?></p>
                    </div>
                <?php } ?>
            </div>
        </div>

    </div>
</main>

<?php require __DIR__ . '/partials/profile_scripts.php'; ?>
</body>
</html>
